<?php

namespace App\Services;

use App\Models\Demande;
use App\Models\Inscription;
use App\Models\Note;
use App\Models\Reussite;
use App\TypeDocument;
use Barryvdh\DomPDF\Facade\Pdf;
use DomainException;
use Illuminate\Support\Collection;

class GenerateurDocumentPdf
{
    public function generer(Demande $demande, int $version): string
    {
        $demande->loadMissing('etudiant');
        $etudiant = $demande->etudiant;

        if ($etudiant === null || blank($etudiant->nom) || blank($etudiant->prenom) || blank($etudiant->apogee)) {
            throw new DomainException('Les informations officielles d’identité de l’étudiant sont incomplètes.');
        }

        $donneesAcademiques = match ($demande->type) {
            TypeDocument::Scolarite => $this->inscription($demande),
            TypeDocument::Reussite => $this->reussite($demande),
            TypeDocument::Releve => $this->notes($demande),
            TypeDocument::Convention => $this->convention($demande),
        };

        $vue = match ($demande->type) {
            TypeDocument::Scolarite => 'pdf.scolarite',
            TypeDocument::Reussite => 'pdf.reussite',
            TypeDocument::Releve => 'pdf.releve',
            TypeDocument::Convention => 'pdf.convention',
        };

        return Pdf::loadView($vue, [
            'demande' => $demande,
            'etudiant' => $etudiant,
            'donneesAcademiques' => $donneesAcademiques,
            'version' => $version,
            'dateGeneration' => now(),
        ])->setPaper('a4')->setOption('isRemoteEnabled', false)->output();
    }

    private function inscription(Demande $demande): Inscription
    {
        $inscriptions = Inscription::query()->where('apogee', $demande->apogee)
            ->where('annee_universitaire', $demande->annee_universitaire)->where('statut', 'VALIDE')->get();

        if ($inscriptions->count() !== 1 || blank($inscriptions->first()?->filiere) || blank($inscriptions->first()?->niveau)) {
            throw new DomainException('Une inscription valide et non ambiguë pour l’année demandée est nécessaire.');
        }

        return $inscriptions->first();
    }

    private function reussite(Demande $demande): Reussite
    {
        $reussite = Reussite::query()->where('apogee', $demande->apogee)
            ->where('annee_reussite', $demande->annee_reussite)
            ->where('diplome_formation', $demande->diplome_formation)->first();

        if ($reussite === null || blank($reussite->annee_reussite) || blank($reussite->diplome_formation)) {
            throw new DomainException('Aucune réussite officielle ne correspond à l’année et au diplôme demandés.');
        }

        return $reussite;
    }

    /** @return Collection<int, Note> */
    private function notes(Demande $demande): Collection
    {
        $notes = Note::query()->where('apogee', $demande->apogee)->where('annee_universitaire', $demande->annee_universitaire)
            ->where('semestre', $demande->periode_semestre)->orderBy('module')->get();

        if ($notes->isEmpty() || $notes->contains(fn (Note $note): bool => blank($note->module) || ! is_numeric($note->note) || ! is_numeric($note->bareme) || (float) $note->bareme <= 0 || (float) $note->note < 0 || (float) $note->note > (float) $note->bareme)) {
            throw new DomainException('Les notes officielles de la période demandée sont absentes ou incohérentes.');
        }

        return $notes;
    }

    private function convention(Demande $demande): null
    {
        foreach (['organisme_accueil', 'adresse_organisme', 'sujet_stage', 'encadrant_organisme', 'contact_organisme'] as $champ) {
            if (blank($demande->{$champ})) {
                throw new DomainException('Les informations du stage sont incomplètes.');
            }
        }

        if ($demande->date_debut === null || $demande->date_fin === null || $demande->date_fin->lt($demande->date_debut)) {
            throw new DomainException('Les dates du stage sont absentes ou incohérentes.');
        }

        return null;
    }
}
