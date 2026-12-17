<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Notifications\AccountApproved;
use App\Support\CustomerNotifier;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use PHPOpenSourceSaver\JWTAuth\Contracts\JWTSubject;

#[Fillable(['name', 'email', 'password', 'phone', 'address', 'erp_contact_id', 'approval_status', 'approved_by', 'is_admin'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements JWTSubject
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, TwoFactorAuthenticatable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
            'is_admin' => 'boolean',
        ];
    }

    public function getJWTIdentifier(): mixed
    {
        return $this->getKey();
    }

    public function getJWTCustomClaims(): array
    {
        return [];
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(Address::class);
    }

    /**
     * Sets the approval status from the admin panel. Approving is one conditional UPDATE, so of two requests (a
     * double click, two admins) only the one that really changes the account sends the "account approved" email;
     * an account that is already approved gets nothing. Approving again after a rejection sends it again.
     */
    public function setApprovalStatus(string $status): void
    {
        if ($status !== 'approved') {
            $this->update(['approval_status' => $status]);

            return;
        }

        $changed = static::whereKey($this->getKey())
            ->where(fn ($q) => $q->whereNull('approval_status')->orWhere('approval_status', '!=', 'approved'))
            ->update(['approval_status' => 'approved']);

        $this->refresh();

        if ($changed === 1) {
            CustomerNotifier::send($this, new AccountApproved);
        }
    }
}
