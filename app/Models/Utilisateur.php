<?php

namespace App\Models;

use App\Support\LeasingDroits;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Utilisateur extends Model
{
    public const ROLE_MANAGER = 'manager';

    public const ROLE_MANAGER_ADMIN = 'manager_admin';

    /** @var list<string> */
    public const ROLES_MANAGER = [self::ROLE_MANAGER, self::ROLE_MANAGER_ADMIN];

    protected $table = 'utilisateurs';

    public $timestamps = false;

    protected $fillable = [
        'nom',
        'prenoms',
        'contact',
        'login',
        'code_commercial',
        'avatar',
        'password',
        'code_pin',
        'leasing_droits',
        'api_token',
        'role',
        'boutique_id',
        'commercial_id',
        'statut_compte',
        'salaire_mensuel',
    ];

    protected $hidden = [
        'password',
        'code_pin',
        'api_token',
    ];

    protected $casts = [
        'statut_compte' => 'boolean',
        'leasing_droits' => 'array',
    ];

    public function boutique(): BelongsTo
    {
        return $this->belongsTo(Boutique::class, 'boutique_id');
    }

    // Ne pas nommer « clients » : ce nom est réservé au scope scopeClients (Utilisateur::clients()).
    public function clientsDuCommercial(): HasMany
    {
        return $this->hasMany(self::class, 'commercial_id')->where('role', 'clients');
    }

    public function paiementsCommissions(): HasMany
    {
        return $this->hasMany(PaiementCommission::class, 'commercial_id');
    }

    public function defaultCommercialCode(): string
    {
        return 'COM-'.str_pad((string) $this->id, 3, '0', STR_PAD_LEFT);
    }

    public function assignDefaultCommercialCode(): void
    {
        if (($this->role ?? null) !== 'commercial' || filled($this->code_commercial)) {
            return;
        }

        $this->update(['code_commercial' => $this->defaultCommercialCode()]);
    }

    public function commandesClient(): HasMany
    {
        return $this->hasMany(Commande::class, 'utilisateur_id');
    }

    public function commandesLivreur(): HasMany
    {
        return $this->hasMany(Commande::class, 'livreur_id');
    }

    public function engins(): HasMany
    {
        return $this->hasMany(Engin::class, 'utilisateur_id');
    }

    public function positions(): HasMany
    {
        return $this->hasMany(Position::class, 'utilisateur_id');
    }

    public function imprevus(): HasMany
    {
        return $this->hasMany(Imprevu::class, 'livreur_id');
    }

    public function dettes(): HasMany
    {
        return $this->hasMany(Dette::class, 'livreur_id');
    }

    public function scopeClients($query)
    {
        return $query->where('role', 'clients');
    }

    public function scopeLivreurs($query)
    {
        return $query->where('role', 'livreur');
    }

    public function scopeAdmins($query)
    {
        return $query->where('role', 'admin');
    }

    public function scopeGestionnaires($query)
    {
        return $query->where('role', 'gestionnaire');
    }

    public function scopeCommerciaux($query)
    {
        return $query->where('role', 'commercial');
    }

    public function scopeManagers($query)
    {
        return $query->whereIn('role', self::ROLES_MANAGER);
    }

    public function scopeActifs($query)
    {
        return $query->where('statut_compte', 1);
    }

    public function estManager(): bool
    {
        return in_array($this->role, self::ROLES_MANAGER, true);
    }

    public function estManagerAdmin(): bool
    {
        return $this->role === self::ROLE_MANAGER_ADMIN;
    }

    public function libelleRoleManager(): string
    {
        return $this->estManagerAdmin() ? 'Manager admin' : 'Manager';
    }

    /**
     * @return array<string, bool>
     */
    public function leasingDroitsEffectifs(): array
    {
        return LeasingDroits::normaliser(
            is_array($this->leasing_droits) ? $this->leasing_droits : null,
            $this->estManagerAdmin()
        );
    }

    public function aDroitLeasing(string $cle): bool
    {
        $droits = $this->leasingDroitsEffectifs();

        return (bool) ($droits[$cle] ?? false);
    }
}
