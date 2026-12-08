<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['apogee', 'cin', 'email', 'nom', 'prenom', 'filiere', 'niveau'])]
class Etudiant extends Model
{
    use HasFactory;

    protected $table = 'etudiants';

    public $timestamps = false;

    protected $primaryKey = 'apogee';

    public $incrementing = false;

    protected $keyType = 'string';

    public function demandes(): HasMany
    {
        return $this->hasMany(Demande::class, 'apogee', 'apogee');
    }

    public function inscriptions(): HasMany
    {
        return $this->hasMany(Inscription::class, 'apogee', 'apogee');
    }

    public function reussites(): HasMany
    {
        return $this->hasMany(Reussite::class, 'apogee', 'apogee');
    }

    public function notes(): HasMany
    {
        return $this->hasMany(Note::class, 'apogee', 'apogee');
    }
}
