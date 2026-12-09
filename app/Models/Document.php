<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['demande_id', 'chemin_prive', 'version', 'date_generation', 'date_verification', 'empreinte_sha256', 'empreinte_verifiee', 'version_verifiee'])]
class Document extends Model
{
    use HasFactory;

    protected $table = 'documents';

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'version_verifiee' => 'integer',
            'date_generation' => 'datetime',
            'date_verification' => 'datetime',
        ];
    }

    public function demande(): BelongsTo
    {
        return $this->belongsTo(Demande::class, 'demande_id', 'id');
    }
}
