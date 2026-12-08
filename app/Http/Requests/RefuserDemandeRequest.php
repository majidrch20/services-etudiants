<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RefuserDemandeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin') !== null;
    }

    public function rules(): array
    {
        return ['motif_refus' => ['required', 'string', 'max:5000', 'regex:/\S/u']];
    }

    public function messages(): array
    {
        return [
            'motif_refus.required' => 'Veuillez saisir le motif du refus.',
            'motif_refus.string' => 'Le motif du refus doit être un texte.',
            'motif_refus.max' => 'Le motif du refus ne doit pas dépasser 5 000 caractères.',
            'motif_refus.regex' => 'Veuillez saisir le motif du refus.',
        ];
    }
}
