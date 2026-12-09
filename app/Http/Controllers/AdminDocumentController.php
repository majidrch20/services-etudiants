<?php

namespace App\Http\Controllers;

use App\Models\Demande;
use App\Services\GestionDocument;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Throwable;

class AdminDocumentController extends Controller
{
    public function generer(Request $request, Demande $demande, GestionDocument $gestion): RedirectResponse
    {
        $donnees = $request->validate(['version' => ['required', 'integer', 'min:0']], [
            'version.*' => 'La version du document est invalide. Actualisez la page.',
        ]);

        try {
            $gestion->generer($demande, (int) $donnees['version']);
            $request->session()->forget('telechargements_pdf.'.$demande->id);
        } catch (DomainException $exception) {
            return back()->withErrors(['document' => $exception->getMessage()]);
        } catch (Throwable) {
            return back()->withErrors(['document' => 'Le PDF n’a pas pu être généré. Le document précédent est conservé.']);
        }

        return back()->with('success', 'Le PDF a été généré. Téléchargez-le et vérifiez-le avant toute acceptation.');
    }

    public function telecharger(Request $request, Demande $demande, GestionDocument $gestion): Response|RedirectResponse
    {
        try {
            $fichier = $gestion->telecharger($demande);
        } catch (DomainException $exception) {
            return back()->withErrors(['document' => $exception->getMessage()]);
        } catch (Throwable) {
            return back()->withErrors(['document' => 'Le PDF ne peut pas être téléchargé pour le moment.']);
        }

        $request->session()->put('telechargements_pdf.'.$demande->id, ['version' => $fichier['version'], 'empreinte' => $fichier['empreinte']]);

        return response($fichier['contenu'], 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="demande-'.$demande->id.'-v'.$fichier['version'].'.pdf"',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function verifier(Request $request, Demande $demande, GestionDocument $gestion): RedirectResponse
    {
        $donnees = $request->validate(['version' => ['required', 'integer', 'min:1']], [
            'version.*' => 'La version du document est invalide. Actualisez la page.',
        ]);

        try {
            $gestion->verifier($demande, (int) $donnees['version'], $request->session()->get('telechargements_pdf.'.$demande->id));
        } catch (DomainException $exception) {
            return back()->withErrors(['document' => $exception->getMessage()]);
        } catch (Throwable) {
            return back()->withErrors(['document' => 'La vérification n’a pas pu être enregistrée.']);
        }

        return back()->with('success', 'La vérification de la version actuelle a été enregistrée.');
    }

    public function accepter(Request $request, Demande $demande, GestionDocument $gestion): RedirectResponse
    {
        $donnees = $request->validate(['version' => ['required', 'integer', 'min:1']], [
            'version.*' => 'La version du document est invalide. Actualisez la page.',
        ]);

        try {
            $gestion->accepter($demande, (int) $donnees['version'], $request->user('admin'));
        } catch (DomainException $exception) {
            return back()->withErrors(['document' => $exception->getMessage()]);
        } catch (Throwable) {
            return back()->withErrors(['document' => 'L’acceptation n’a pas pu être enregistrée.']);
        }

        return back()->with('success', 'La demande a été acceptée. La notification est en attente d’envoi.');
    }
}
