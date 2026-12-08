<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['apogee', 'annee_universitaire', 'semestre', 'module', 'note', 'bareme'])]
class Note extends Model
{
    use HasFactory;

    protected $table = 'notes';

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'note' => 'decimal:2',
            'bareme' => 'decimal:2',
        ];
    }

    public function etudiant(): BelongsTo
    {
        return $this->belongsTo(Etudiant::class, 'apogee', 'apogee');
    }
}
