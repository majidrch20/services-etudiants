<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['login', 'mot_de_passe_hash'])]
class Administrateur extends Model
{
    use HasFactory;

    protected $table = 'administrateurs';

    public $timestamps = false;

    protected $hidden = ['mot_de_passe_hash'];

    protected function casts(): array
    {
        return [
            'mot_de_passe_hash' => 'hashed',
        ];
    }

    public function demandesDecidees(): HasMany
    {
        return $this->hasMany(Demande::class, 'decideur_id', 'id');
    }

    public function reclamationsRepondues(): HasMany
    {
        return $this->hasMany(Reclamation::class, 'repondant_id', 'id');
    }
}
