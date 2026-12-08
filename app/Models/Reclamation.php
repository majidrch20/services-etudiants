<?php

namespace App\Models;

use App\EtatReclamation;
use App\MotifReclamation;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['reference', 'demande_id', 'repondant_id', 'motif', 'message', 'etat', 'date_depot', 'reponse', 'date_reponse'])]
class Reclamation extends Model
{
    use HasFactory;

    protected $table = 'reclamations';

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'motif' => MotifReclamation::class,
            'etat' => EtatReclamation::class,
            'date_depot' => 'datetime',
            'date_reponse' => 'datetime',
        ];
    }

    public function demande(): BelongsTo
    {
        return $this->belongsTo(Demande::class, 'demande_id', 'id');
    }

    public function repondant(): BelongsTo
    {
        return $this->belongsTo(Administrateur::class, 'repondant_id', 'id');
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class, 'reclamation_id', 'id');
    }
}
