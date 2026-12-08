<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['apogee', 'annee_reussite', 'diplome_formation'])]
class Reussite extends Model
{
    use HasFactory;

    protected $table = 'reussites';

    public $timestamps = false;

    public function etudiant(): BelongsTo
    {
        return $this->belongsTo(Etudiant::class, 'apogee', 'apogee');
    }
}
