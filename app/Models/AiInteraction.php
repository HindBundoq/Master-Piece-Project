<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiInteraction extends Model
{
    const UPDATED_AT = null;

    protected $fillable = [
        'user_id',
        'tool',
        'user_input',
        'understood',
        'response',
        'suggested_product_ids',
        'feedback',
    ];

    protected function casts(): array
    {
        return [
            'understood' => 'array',            // JSON <-> PHP array
            'suggested_product_ids' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
