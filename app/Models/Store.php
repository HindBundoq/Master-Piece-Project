<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Store extends Model
{
    /**
     * Admin-only fields (status, plan, commission_rate, reviewed_*)
     * are NOT fillable: they change only through the admin actions
     * (approve / reject / pause / activate), never from a form.
     */
    protected $fillable = [
        'owner_id',
        'name',
        'slug',
        'logo',
        'description',
        'phone',
        'email',
        'commercial_register_no',
        'application_message',
    ];

    protected function casts(): array
    {
        return [
            'commission_rate' => 'decimal:2',
            'subscription_free_until' => 'date',
            'reviewed_at' => 'datetime',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /** Usage: Store::status('pending')->get() */
    public function scopeStatus(Builder $query, string $status): Builder
    {
        return $query->where('status', $status);
    }
}
