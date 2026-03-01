<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Support\MediaStorage;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, HasRoles;

    public const ROLE_SUPER_ADMIN = 'super_admin';
    public const ROLE_BUSINESS = 'talle';
    public const ROLE_INDIVIDUAL = 'individual';
    public const ROLE_TECH = 'tech';
    public const ROLE_DEMO = 'demo';
    public const CORE_SPATIE_ROLES = [
        'super_admin',
        'team_owner',
        'team_worker',
        'individual',
        'demo',
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'parent_id',
        'license_type',
        'status',
        'is_public_profile',
        'public_bio',
        'store_slug',
        'store_display_name',
        'profile_image_path',
        'cover_image_path',
        'website_url',
        'facebook_url',
        'instagram_url',
        'tiktok_url',
        'youtube_url',
        'contact_phone',
        'whatsapp_phone',
        'contact_email',
        'business_address',
        'business_hours',
        'dashboard_accent_color',
        'dashboard_background_path',
        'current_section',
        'last_seen_at',
        'max_sessions',
        'license_expires_at',
        'recovery_key',
        'recovery_key_expires_at',
        'scheduled_for_deletion_at',
    ];

    /**
     * Generate a unique recovery key for the user.
     */
    public static function generateRecoveryKey()
    {
        return strtoupper(\Illuminate\Support\Str::random(4) . '-' . \Illuminate\Support\Str::random(4) . '-' . \Illuminate\Support\Str::random(4) . '-' . \Illuminate\Support\Str::random(4));
    }

    public function parent()
    {
        return $this->belongsTo(User::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(User::class, 'parent_id');
    }

    public function sessions()
    {
        return $this->hasMany(Session::class, 'user_id'); // We need a Session model or just use the table
    }

    public function products()
    {
        return $this->hasMany(Product::class, 'business_id');
    }

    public function inventoryItems()
    {
        return $this->hasMany(InventoryItem::class, 'business_id');
    }

    public function onlineProducts()
    {
        return $this->hasMany(OnlineProduct::class, 'business_id');
    }

    public function publicProducts()
    {
        return $this->hasMany(OnlineProduct::class, 'business_id')
            ->where('is_published', true)
            ->where('is_active', true);
    }

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'recovery_key',
    ];

    /**
     * Check if user is super admin.
     */
    public function isSuperAdmin()
    {
        return $this->role === self::ROLE_SUPER_ADMIN;
    }

    public function isTalle()
    {
        return $this->role === self::ROLE_BUSINESS;
    }

    public function isTeamOwner(): bool
    {
        return $this->hasRole('team_owner') || $this->isTalle();
    }

    public function canManagePublicStoreProfile(): bool
    {
        return $this->isTalle() || $this->isIndividual() || $this->hasRole('team_owner') || $this->isSuperAdmin();
    }

    public function isTeamWorker(): bool
    {
        return $this->hasRole('team_worker') || $this->isTech();
    }

    public function canManageTeamRepairs(): bool
    {
        return $this->isSuperAdmin() || $this->isTeamOwner();
    }

    public function isActiveAccount(): bool
    {
        return mb_strtolower((string) $this->status) === 'active';
    }

    public function isOperationalTechnician(): bool
    {
        return $this->isTeamWorker() || $this->isIndividual();
    }

    public function isIndividual()
    {
        return $this->role === self::ROLE_INDIVIDUAL;
    }

    public function isTech()
    {
        return $this->role === self::ROLE_TECH;
    }

    public function isDemo()
    {
        return $this->role === self::ROLE_DEMO;
    }

    public function setRoleAttribute(string $value): void
    {
        $normalized = match ($value) {
            'superadmin' => self::ROLE_SUPER_ADMIN,
            'admin' => self::ROLE_BUSINESS,
            'technician' => self::ROLE_TECH,
            default => $value,
        };

        $this->attributes['role'] = $normalized;
    }

    public static function spatieRoleToLegacyRole(string $spatieRole): string
    {
        return match ($spatieRole) {
            'super_admin' => self::ROLE_SUPER_ADMIN,
            'team_owner' => self::ROLE_BUSINESS,
            'team_worker' => self::ROLE_TECH,
            'individual' => self::ROLE_INDIVIDUAL,
            default => self::ROLE_DEMO,
        };
    }

    /**
     * Resolve the primary legacy role from one or more Spatie roles.
     *
     * Priority: super_admin > team_owner > team_worker > individual > demo.
     *
     * @param array<int, string> $spatieRoles
     */
    public static function resolveLegacyRoleFromSpatieRoles(array $spatieRoles): string
    {
        $uniqueRoles = array_values(array_unique(array_map(static fn ($role) => (string) $role, $spatieRoles)));

        foreach (self::CORE_SPATIE_ROLES as $priorityRole) {
            if (in_array($priorityRole, $uniqueRoles, true)) {
                return self::spatieRoleToLegacyRole($priorityRole);
            }
        }

        return self::ROLE_DEMO;
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'license_expires_at' => 'datetime',
            'recovery_key_expires_at' => 'datetime',
            'scheduled_for_deletion_at' => 'datetime',
            'last_seen_at' => 'datetime',
            'is_public_profile' => 'boolean',
            'password' => 'hashed',
        ];
    }

    public function getProfileImageUrlAttribute(): ?string
    {
        return MediaStorage::url($this->profile_image_path);
    }

    public function getCoverImageUrlAttribute(): ?string
    {
        return MediaStorage::url($this->cover_image_path);
    }

    public function getDashboardBackgroundUrlAttribute(): ?string
    {
        return MediaStorage::url($this->dashboard_background_path);
    }

    public function getDisplayStoreNameAttribute(): string
    {
        return trim((string) ($this->store_display_name ?: $this->name));
    }
}
