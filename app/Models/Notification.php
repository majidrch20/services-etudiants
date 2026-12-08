<?php

namespace App\Models;

use App\EtatEnvoi;
use App\TypeNotification;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['demande_id', 'reclamation_id', 'type', 'destinataire', 'etat', 'tentatives', 'date_creation', 'date_dernier_envoi', 'derniere_erreur'])]
class Notification extends Model
{
    use HasFactory;

    protected $table = 'notifications';

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'type' => TypeNotification::class,
            'etat' => EtatEnvoi::class,
            'tentatives' => 'integer',
            'date_creation' => 'datetime',
            'date_dernier_envoi' => 'datetime',
        ];
    }

    public function demande(): BelongsTo
    {
        return $this->belongsTo(Demande::class, 'demande_id', 'id');
    }

    public function reclamation(): BelongsTo
    {
        return $this->belongsTo(Reclamation::class, 'reclamation_id', 'id');
    }
}
