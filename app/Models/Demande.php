<?php

namespace App\Models;

use App\StatutDemande;
use App\TypeDocument;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['reference', 'apogee', 'decideur_id', 'cle_soumission', 'type', 'statut', 'date_depot', 'date_decision', 'motif_refus', 'annee_universitaire', 'annee_reussite', 'diplome_formation', 'periode_semestre', 'organisme_accueil', 'adresse_organisme', 'sujet_stage', 'date_debut', 'date_fin', 'encadrant_organisme', 'contact_organisme'])]
class Demande extends Model
{
    use HasFactory;

    protected $table = 'demandes';

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'type' => TypeDocument::class,
            'statut' => StatutDemande::class,
            'date_depot' => 'datetime',
            'date_decision' => 'datetime',
            'date_debut' => 'date',
            'date_fin' => 'date',
        ];
    }

    public function etudiant(): BelongsTo
    {
        return $this->belongsTo(Etudiant::class, 'apogee', 'apogee');
    }

    public function decideur(): BelongsTo
    {
        return $this->belongsTo(Administrateur::class, 'decideur_id', 'id');
    }

    public function document(): HasOne
    {
        return $this->hasOne(Document::class, 'demande_id', 'id');
    }

    public function reclamations(): HasMany
    {
        return $this->hasMany(Reclamation::class, 'demande_id', 'id');
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class, 'demande_id', 'id');
    }
}
