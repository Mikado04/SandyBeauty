<?php

namespace App\Models;

use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    /** @use HasFactory<\Database\Factories\OrderFactory> */
    use HasFactory;

    /**
     * `total`, `reference` et `status` sont absents à dessein : ils sont calculés
     * ou attribués par le serveur, jamais renseignés depuis une requête.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'customer_name',
        'customer_phone',
        'customer_email',
        'delivery_address',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'status'       => OrderStatus::class,
            'total'        => 'decimal:2',
            'confirmed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class)->orderBy('id');
    }

    /**
     * Référence lisible, dérivée de l'identifiant après insertion.
     *
     * Déduire la référence de l'id plutôt que de tirer un compteur à part évite
     * toute course entre deux commandes simultanées : l'unicité est déjà garantie
     * par la clé primaire.
     */
    public function attribuerReference(): void
    {
        $this->forceFill([
            'reference' => sprintf('SB-%s-%06d', $this->created_at->format('Y'), $this->id),
        ])->save();
    }

    /**
     * Somme des lignes. Le total stocké ne doit jamais être recalculé après coup :
     * cette méthode sert à l'établir à la création, pas à le rafraîchir.
     */
    public function calculerTotal(): string
    {
        return (string) $this->items()->sum('line_total');
    }

    public function estAuClient(User $utilisateur): bool
    {
        return $this->user_id === $utilisateur->id;
    }
}
