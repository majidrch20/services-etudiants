<?php

namespace App\Http\Requests;

use App\TypeDocument;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class StoreDemandeEtudianteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $type = $this->input('type');
        $estConvention = $type === TypeDocument::Convention->value;

        return [
            'email' => ['required', 'string', 'email', 'max:254'],
            'apogee' => ['required', 'string', 'max:30'],
            'cin' => ['required', 'string', 'max:30'],
            'type' => ['required', Rule::enum(TypeDocument::class)],
            'cle_soumission' => ['required', 'uuid', 'max:64'],
            'annee_universitaire' => [Rule::excludeIf(! in_array($type, [TypeDocument::Scolarite->value, TypeDocument::Releve->value], true)), 'required', 'string', 'max:15'],
            'annee_reussite' => [Rule::excludeIf($type !== TypeDocument::Reussite->value), 'required', 'string', 'max:15'],
            'diplome_formation' => [Rule::excludeIf($type !== TypeDocument::Reussite->value), 'required', 'string', 'max:150'],
            'periode_semestre' => [Rule::excludeIf($type !== TypeDocument::Releve->value), 'required', 'string', 'max:50'],
            'organisme_accueil' => [Rule::excludeIf(! $estConvention), 'required', 'string', 'max:150'],
            'adresse_organisme' => [Rule::excludeIf(! $estConvention), 'required', 'string', 'max:5000'],
            'sujet_stage' => [Rule::excludeIf(! $estConvention), 'required', 'string', 'max:5000'],
            'date_debut' => [Rule::excludeIf(! $estConvention), 'required', 'date_format:Y-m-d'],
            'date_fin' => [Rule::excludeIf(! $estConvention), 'required', 'date_format:Y-m-d', 'after_or_equal:date_debut'],
            'encadrant_organisme' => [Rule::excludeIf(! $estConvention), 'required', 'string', 'max:150'],
            'contact_organisme' => [Rule::excludeIf(! $estConvention), 'required', 'string', 'max:254'],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => 'Le champ :attribute est obligatoire.',
            'string' => 'Le champ :attribute est invalide.',
            'email' => 'Veuillez saisir une adresse e-mail valide.',
            'max' => 'Le champ :attribute est trop long.',
            'Illuminate\\Validation\\Rules\\Enum' => 'Veuillez choisir un type de document valide.',
            'uuid' => 'La session du formulaire a expiré. Veuillez recommencer.',
            'date_format' => 'Veuillez saisir une date valide pour :attribute.',
            'after_or_equal' => 'La date de fin doit être égale ou postérieure à la date de début.',
        ];
    }

    public function attributes(): array
    {
        return [
            'email' => 'adresse e-mail', 'apogee' => 'numéro Apogée', 'cin' => 'CIN',
            'type' => 'type de document', 'cle_soumission' => 'clé de soumission',
            'annee_universitaire' => 'année universitaire', 'annee_reussite' => 'année de réussite',
            'diplome_formation' => 'diplôme ou formation', 'periode_semestre' => 'semestre ou période',
            'organisme_accueil' => 'organisme d’accueil', 'adresse_organisme' => 'adresse de l’organisme',
            'sujet_stage' => 'sujet du stage', 'date_debut' => 'date de début', 'date_fin' => 'date de fin',
            'encadrant_organisme' => 'encadrant', 'contact_organisme' => 'coordonnées de contact',
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        $ancienFormulaire = [];
        $type = $this->input('type');
        $cle = $this->input('cle_soumission');

        if (is_string($type) && TypeDocument::tryFrom($type) !== null) {
            $ancienFormulaire['type'] = $type;
        }

        if (is_string($cle) && Str::isUuid($cle)) {
            $ancienFormulaire['cle_soumission'] = $cle;
        }

        throw new ValidationException($validator, redirect()->back()
            ->withErrors($validator)
            ->withInput($ancienFormulaire));
    }
}
