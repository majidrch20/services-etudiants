<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['apogee', 'annee_universitaire', 'filiere', 'niveau', 'statut'])]
class Inscription extends Model
{
    use HasFactory;

    protected $table = 'inscriptions';

    public $timestamps = false;

    public function etudiant(): BelongsTo
    {
        return $this->belongsTo(Etudiant::class, 'apogee', 'apogee');
    }
}
