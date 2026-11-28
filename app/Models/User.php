<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * Mass assignable attributes.
     * "role" is NOT here on purpose: nobody can make himself admin
     * by sending role=admin in a request. Set it explicitly in code.
     */
    protected $fillable = [
        'first_name',
        'last_name',
        'username',
        'email',
        'phone',
        'avatar',
        'bio',
        'wishlist_visibility',
        'allow_anonymous_gifts',
        'address_zone',
        'address_area',
        'address_details',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'allow_anonymous_gifts' => 'boolean',
        ];
    }

    /**
     * Full name, read-only: $user->name
     * Keeps Breeze views (that use ->name) working after we split the name.
     */
    protected function name(): Attribute
    {
        return Attribute::make(
            get: fn () => trim($this->first_name.' '.$this->last_name),
        );
    }

    // ---------- Role helpers ----------

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isStoreOwner(): bool
    {
        return $this->role === 'store_owner';
    }

    // ---------- Relationships ----------

    public function store(): HasOne
    {
        return $this->hasOne(Store::class, 'owner_id');
    }

    /** People this user follows. */
    public function following(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'follows', 'follower_id', 'following_id')
            ->withPivot('created_at');
    }

    /** People who follow this user. */
    public function followers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'follows', 'following_id', 'follower_id')
            ->withPivot('created_at');
    }

    public function userOccasions(): HasMany
    {
        return $this->hasMany(UserOccasion::class);
    }

    public function wishlistItems(): HasMany
    {
        return $this->hasMany(WishlistItem::class);
    }

    public function contributions(): HasMany
    {
        return $this->hasMany(Contribution::class, 'contributor_id');
    }

    /** Orders this user paid for. */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'buyer_id');
    }

    /** Gifts this user received. */
    public function receivedOrders(): HasMany
    {
        return $this->hasMany(Order::class, 'recipient_user_id');
    }

    public function walletTransactions(): HasMany
    {
        return $this->hasMany(WalletTransaction::class);
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class, 'reporter_id');
    }

    public function aiInteractions(): HasMany
    {
        return $this->hasMany(AiInteraction::class);
    }

    // ---------- Wallet balances (ledger) ----------

    public function pointsBalance(): float
    {
        return (float) $this->walletTransactions()->where('kind', 'points')->sum('amount');
    }

    public function creditBalance(): float
    {
        return (float) $this->walletTransactions()->where('kind', 'credit')->sum('amount');
    }
}
