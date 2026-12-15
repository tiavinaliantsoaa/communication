<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    public const ROLES = [
        'super_admin' => 'Super Admin',
        'direction' => 'Direction',
        'administrateur' => 'Administrateur',
        'responsable_communication' => 'Responsable Communication',
        'gestionnaire_budget' => 'Gestionnaire Budget',
        'stagiaire' => 'Stagiaire',
        'parent' => 'Parent',
        'enseignant' => 'Enseignant',
        'etudiant' => 'Étudiant',
    ];

    public const ROLES_HORS_STAFF = ['parent', 'etudiant'];

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'departement_id',
        'avatar_path',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'must_change_password' => 'boolean',
    ];

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class);
    }

    public function departement(): BelongsTo
    {
        return $this->belongsTo(Departement::class);
    }

    public function roleRef(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'role_id');
    }

    public function enfants(): HasMany
    {
        return $this->hasMany(EcoleEtudiant::class, 'parent_user_id');
    }

    public function isDirection(): bool
    {
        return $this->role === 'direction';
    }

    public function isParent(): bool
    {
        return $this->role === 'parent';
    }

    public function isEnseignant(): bool
    {
        return $this->role === 'enseignant';
    }

    public function isEtudiant(): bool
    {
        return $this->role === 'etudiant';
    }

    public function isCompteEcole(): bool
    {
        return $this->isParent() || $this->isEnseignant() || $this->isEtudiant();
    }

    public function doitChangerMotDePasse(): bool
    {
        return $this->isCompteEcole() && (bool) $this->must_change_password;
    }

    public function ficheEnseignant(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(EcoleEnseignant::class, 'user_id');
    }

    public function ficheEtudiant(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(EcoleEtudiant::class, 'user_id');
    }

    public function estDepartementDirection(): bool
    {
        if ($this->isDirection()) {
            return true;
        }

        if (! $this->departement_id) {
            return false;
        }

        return $this->departement?->slug === 'direction';
    }

    public function peutChoisirDepartement(): bool
    {
        return $this->isSuperAdmin() || $this->estDepartementDirection();
    }

    /**
     * Department whose data this session can see.
     * Super admins and Direction can switch; everyone else stays on their assignment.
     */
    public function currentDepartementId(): ?int
    {
        if ($this->peutChoisirDepartement()) {
            $selected = session('departement_actif_id');
            if ($selected) {
                return (int) $selected;
            }
        }

        return $this->departement_id ? (int) $this->departement_id : null;
    }

    /**
     * Super admins without an assignment or an active switch see every department.
     * Assigned users, including super admins, only see their current department.
     */
    public function restrictsDepartementData(): bool
    {
        if ($this->isSuperAdmin() && ! $this->currentDepartementId()) {
            return false;
        }

        return true;
    }

    public function scopeStaff(Builder $query): Builder
    {
        return $query->whereNotIn('role', self::ROLES_HORS_STAFF)
            ->where(function (Builder $query) {
                $query->whereNull('role_id')
                    ->orWhereNotIn('role_id', function ($roles) {
                        $roles->select('id')->from('roles')->whereIn('slug', self::ROLES_HORS_STAFF);
                    });
            });
    }

    public function scopeInCurrentDepartement(Builder $query): Builder
    {
        $user = auth()->user();
        if (! $user || ! $user->restrictsDepartementData()) {
            return $query;
        }

        $departementId = $user->currentDepartementId();
        if (! $departementId) {
            return $query->whereRaw('0 = 1');
        }

        return $query->where($query->getModel()->getTable().'.departement_id', $departementId);
    }

    public function getRoleLabelAttribute(): string
    {
        $fromDb = Role::where('slug', $this->role)->value('name');

        return $fromDb ?: (self::ROLES[$this->role] ?? $this->role);
    }

    public static function roleOptions(): array
    {
        $db = Role::orderBy('name')->pluck('name', 'slug')->all();

        return $db ?: self::ROLES;
    }

    public static function staffRoleOptions(): array
    {
        return array_diff_key(static::roleOptions(), array_flip(self::ROLES_HORS_STAFF));
    }

    public function isAdmin(): bool
    {
        return in_array($this->role, ['super_admin', 'administrateur'], true);
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === 'super_admin';
    }

    public function estEquipePedagogique(): bool
    {
        $departementId = $this->currentDepartementId();
        if (! $departementId) {
            return false;
        }

        if ((int) $this->departement_id === $departementId && $this->relationLoaded('departement') && $this->departement) {
            return $this->departement->slug === 'pedagogique';
        }

        return Departement::query()->whereKey($departementId)->value('slug') === 'pedagogique';
    }

    public function peutModifierFicheEleve(): bool
    {
        return $this->estEquipePedagogique() && $this->canAccess('ecole.update');
    }

    public function canValidateEditorial(): bool
    {
        return $this->canValidateCalendar(\App\Models\EditorialEvent::SERVICE_EDITORIAL);
    }

    public function canValidateCalendar(string $service = \App\Models\EditorialEvent::SERVICE_EDITORIAL): bool
    {
        $permission = \App\Models\EditorialEvent::serviceMeta($service)['permission_prefix'].'.validate';

        return $this->isSuperAdmin() || $this->canAccess($permission);
    }

    public function canApproveDepense(): bool
    {
        return $this->isSuperAdmin() || $this->canAccess('depenses.approve');
    }

    /**
     * Check a permission key. Super admin always allowed.
     * Uses direct user permissions (synced from role / customized).
     */
    public function canAccess(string $permission): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        if ($this->relationLoaded('permissions')) {
            return $this->permissions->contains('key', $permission);
        }

        return $this->permissions()->where('key', $permission)->exists();
    }

    public function canAccessAny(array $permissions): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        foreach ($permissions as $permission) {
            if ($this->canAccess($permission)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Named route used after login / when visiting "/".
     * Uses the role's "Page de démarrage" when the user cannot access the general dashboard.
     */
    public function homeRouteName(): string
    {
        if ($this->isCompteEcole()) {
            return 'ecole.dashboard';
        }

        if ($this->canAccess('dashboard.view') && \App\Support\NavbarMenu::enabled($this->currentDepartementId(), 'dashboard')) {
            return 'dashboard';
        }

        $role = Role::where('slug', $this->role)->first();
        $preferred = $role?->home_route;

        if ($preferred && $this->canUseHomeRoute($preferred)) {
            return $preferred;
        }

        foreach (Role::homePageOptions() as $routeName => $meta) {
            if ($routeName === 'dashboard') {
                continue;
            }
            if ($this->canUseHomeRoute($routeName)) {
                return $routeName;
            }
        }

        return 'profile.edit';
    }

    public function homeUrl(): string
    {
        $name = $this->homeRouteName();

        try {
            return route($name);
        } catch (\Throwable) {
            return route('profile.edit');
        }
    }

    public function canUseHomeRoute(string $routeName): bool
    {
        $options = Role::homePageOptions();
        if (! isset($options[$routeName])) {
            return false;
        }

        $permission = $options[$routeName]['permission'] ?? '';
        if ($permission === '' || $permission === null) {
            return true;
        }

        if (! $this->canAccess($permission)) {
            return false;
        }

        $menuKey = \App\Support\NavbarMenu::keyForRoute($routeName);

        return $menuKey === null || \App\Support\NavbarMenu::enabled($this->currentDepartementId(), $menuKey);
    }

    public function projetCartes(): BelongsToMany
    {
        return $this->belongsToMany(ProjetCarte::class, 'projet_carte_user');
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/', trim($this->name)) ?: [];
        $initials = collect($parts)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->take(2)->implode('');

        return $initials !== '' ? $initials : '?';
    }

    public function chatColor(): string
    {
        $colors = ['#e542a3', '#1fa855', '#53bdeb', '#7f66ff', '#ff8a3d', '#00a884', '#ff2e74', '#0063cb'];

        return $colors[abs(crc32((string) $this->id)) % count($colors)];
    }

    /**
     * Handle used for @mentions (part before @ in email, lowercased).
     */
    public function getUsernameAttribute(): string
    {
        $local = strstr((string) $this->email, '@', true);

        return strtolower($local !== false ? $local : preg_replace('/\s+/', '', $this->name) ?? 'user');
    }

    public function toMentionArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'username' => $this->username,
            'avatar_url' => $this->avatar_url,
            'initials' => $this->initials(),
        ];
    }

    /**
     * @return \Illuminate\Support\Collection<int, self>
     */
    public static function findByMentionHandles(array $handles)
    {
        $handles = collect($handles)
            ->map(fn ($h) => strtolower(ltrim((string) $h, '@')))
            ->filter()
            ->unique()
            ->values();

        if ($handles->isEmpty()) {
            return collect();
        }

        return static::query()
            ->staff()
            ->inCurrentDepartement()
            ->get(['id', 'name', 'email', 'avatar_path'])
            ->filter(fn (self $user) => $handles->contains($user->username))
            ->values();
    }

    public function getAvatarUrlAttribute(): ?string
    {
        if (! $this->avatar_path) {
            return null;
        }

        return Storage::disk('public')->url($this->avatar_path);
    }

    protected static function booted(): void
    {
        static::saving(function (User $user) {
            if ($user->role && ($user->isDirty('role') || $user->role_id === null)) {
                $roleId = Role::query()->where('slug', $user->role)->value('id');
                if ($roleId) {
                    $user->role_id = $roleId;
                }
            }
        });

        static::creating(function (User $user) {
            if (in_array($user->role, ['etudiant', 'parent', 'enseignant'], true)) {
                $user->must_change_password = true;
            }
        });

        static::deleting(function (User $user) {
            if ($user->avatar_path) {
                Storage::disk('public')->delete($user->avatar_path);
            }
        });
    }
}
