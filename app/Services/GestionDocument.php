<?php

namespace App\Services;

use App\EtatEnvoi;
use App\Models\Administrateur;
use App\Models\Demande;
use App\Models\Document;
use App\Models\Notification;
use App\StatutDemande;
use App\TypeNotification;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class GestionDocument
{
    public function __construct(private GenerateurDocumentPdf $generateur) {}

    public function generer(Demande $demande, int $versionAttendue): void
    {
        $nouveauChemin = null;
        $ancienChemin = null;

        try {
            DB::transaction(function () use ($demande, $versionAttendue, &$nouveauChemin, &$ancienChemin): void {
                $demandeVerrouillee = $this->demandeEnAttente($demande);
                $document = Document::query()->where('demande_id', $demande->id)->lockForUpdate()->first();
                $version = $document?->version ?? 0;

                if ($version !== $versionAttendue) {
                    throw new DomainException('Le document a changé. Actualisez la page avant de continuer.');
                }

                $contenu = $this->generateur->generer($demandeVerrouillee, $version + 1);
                $this->verifierFormatPdf($contenu);
                $empreinte = hash('sha256', $contenu);
                $nouveauChemin = $demande->id.'/'.Str::uuid().'.pdf';
                $disque = Storage::disk('documents_prives');
                $disque->put($nouveauChemin, $contenu);

                if (! $disque->exists($nouveauChemin) || ! hash_equals($empreinte, hash('sha256', $disque->get($nouveauChemin)))) {
                    throw new DomainException('Le PDF n’a pas pu être enregistré correctement.');
                }

                $ancienChemin = $document?->chemin_prive;
                $document ??= new Document(['demande_id' => $demande->id]);
                $document->fill([
                    'chemin_prive' => $nouveauChemin,
                    'version' => $version + 1,
                    'date_generation' => now(),
                    'date_verification' => null,
                    'version_verifiee' => null,
                    'empreinte_sha256' => $empreinte,
                    'empreinte_verifiee' => null,
                ])->save();
            });
        } catch (Throwable $exception) {
            if ($nouveauChemin !== null) {
                try {
                    Storage::disk('documents_prives')->delete($nouveauChemin);
                } catch (Throwable) {
                    // Le fichier non référencé reste privé si le nettoyage échoue.
                }
            }

            throw $exception;
        }

        if ($ancienChemin !== null && $this->cheminAutorise($demande->id, $ancienChemin)) {
            try {
                Storage::disk('documents_prives')->delete($ancienChemin);
            } catch (Throwable) {
                // Le document courant reste valide si la suppression de l’ancienne version échoue.
            }
        }
    }

    /** @return array{contenu: string, version: int, empreinte: string} */
    public function telecharger(Demande $demande): array
    {
        return DB::transaction(function () use ($demande): array {
            Demande::query()->whereKey($demande->id)->lockForUpdate()->firstOrFail();
            $document = Document::query()->where('demande_id', $demande->id)->lockForUpdate()->first();

            if ($document === null) {
                throw new DomainException('Aucun PDF généré n’est disponible pour cette demande.');
            }

            return ['contenu' => $this->contenuValide($document), 'version' => $document->version, 'empreinte' => $document->empreinte_sha256];
        });
    }

    public function estDisponible(?Document $document): bool
    {
        if ($document === null) {
            return false;
        }

        try {
            $this->contenuValide($document);

            return true;
        } catch (Throwable) {
            return false;
        }
    }

    public function verifier(Demande $demande, int $versionAttendue, ?array $telechargement): void
    {
        DB::transaction(function () use ($demande, $versionAttendue, $telechargement): void {
            $this->demandeEnAttente($demande);
            $document = Document::query()->where('demande_id', $demande->id)->lockForUpdate()->first();
            $this->verifierVersion($document, $versionAttendue);
            $this->contenuValide($document);

            if (($telechargement['version'] ?? null) !== $document->version || ! is_string($telechargement['empreinte'] ?? null) || ! hash_equals($document->empreinte_sha256, $telechargement['empreinte'])) {
                throw new DomainException('Téléchargez la version actuelle du PDF avant de confirmer sa vérification.');
            }

            $document->update(['date_verification' => now(), 'version_verifiee' => $document->version, 'empreinte_verifiee' => $document->empreinte_sha256]);
        });
    }

    public function accepter(Demande $demande, int $versionAttendue, Administrateur $administrateur): void
    {
        DB::transaction(function () use ($demande, $versionAttendue, $administrateur): void {
            $demandeVerrouillee = $this->demandeEnAttente($demande);
            $document = Document::query()->where('demande_id', $demande->id)->lockForUpdate()->first();
            $this->verifierVersion($document, $versionAttendue);
            $this->contenuValide($document);

            if ($document->date_verification === null || $document->version_verifiee !== $document->version || ! is_string($document->empreinte_verifiee) || ! hash_equals($document->empreinte_sha256, $document->empreinte_verifiee)) {
                throw new DomainException('La version actuelle du PDF doit être vérifiée avant l’acceptation.');
            }

            $modifiee = Demande::query()->whereKey($demande->id)->where('statut', StatutDemande::EnAttente)->update([
                'statut' => StatutDemande::Acceptee->value,
                'decideur_id' => $administrateur->getAuthIdentifier(),
                'date_decision' => now(),
                'motif_refus' => null,
            ]);

            if ($modifiee !== 1) {
                throw new DomainException('Cette demande a déjà été traitée.');
            }

            Notification::create([
                'demande_id' => $demande->id,
                'type' => TypeNotification::Acceptation,
                'destinataire' => $demandeVerrouillee->etudiant()->value('email'),
                'etat' => EtatEnvoi::AEnvoyer,
                'tentatives' => 0,
                'date_creation' => now(),
            ]);
        });
    }

    private function demandeEnAttente(Demande $demande): Demande
    {
        $verrouillee = Demande::query()->whereKey($demande->id)->lockForUpdate()->firstOrFail();

        if ($verrouillee->statut !== StatutDemande::EnAttente) {
            throw new DomainException('Cette demande a déjà été traitée et ne peut plus être modifiée.');
        }

        return $verrouillee;
    }

    private function verifierVersion(?Document $document, int $versionAttendue): void
    {
        if ($document === null) {
            throw new DomainException('Aucun PDF généré n’est disponible pour cette demande.');
        }

        if ($document->version !== $versionAttendue) {
            throw new DomainException('Le document a changé. Actualisez la page avant de continuer.');
        }
    }

    private function contenuValide(Document $document): string
    {
        if (! $this->cheminAutorise($document->demande_id, $document->chemin_prive) || ! is_string($document->empreinte_sha256) || ! Storage::disk('documents_prives')->exists($document->chemin_prive)) {
            throw new DomainException('Le PDF est absent ou ne peut pas être vérifié. Régénérez-le.');
        }

        $contenu = Storage::disk('documents_prives')->get($document->chemin_prive);
        $this->verifierFormatPdf($contenu);

        if (! hash_equals($document->empreinte_sha256, hash('sha256', $contenu))) {
            throw new DomainException('Le PDF a été modifié ou est endommagé. Régénérez-le.');
        }

        return $contenu;
    }

    private function cheminAutorise(int $demandeId, string $chemin): bool
    {
        return (bool) preg_match('/^'.preg_quote((string) $demandeId, '/').'\/[0-9a-f-]{36}\.pdf$/i', $chemin);
    }

    private function verifierFormatPdf(string $contenu): void
    {
        if (! str_starts_with($contenu, '%PDF-') || ! str_ends_with(rtrim($contenu), '%%EOF')) {
            throw new DomainException('Le fichier PDF est invalide ou incomplet.');
        }
    }
}
