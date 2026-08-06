<?php

namespace App\Enums;

enum OrderStatus: string
{
    case Pending   = 'pending';
    case Confirmed = 'confirmed';
    case Shipped   = 'shipped';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending   => 'En attente de confirmation',
            self::Confirmed => 'Confirmée',
            self::Shipped   => 'Expédiée',
            self::Delivered => 'Livrée',
            self::Cancelled => 'Annulée',
        };
    }

    /**
     * Statuts atteignables depuis celui-ci.
     *
     * Le cycle est volontairement à sens unique, sauf l'annulation : laisser un
     * administrateur repasser « livrée » en « en attente » rendrait l'historique
     * incompréhensible et fausserait toute reprise de stock.
     *
     * @return array<int, self>
     */
    public function transitionsPossibles(): array
    {
        return match ($this) {
            self::Pending   => [self::Confirmed, self::Cancelled],
            self::Confirmed => [self::Shipped, self::Cancelled],
            self::Shipped   => [self::Delivered],
            self::Delivered, self::Cancelled => [],
        };
    }

    public function peutPasserA(self $cible): bool
    {
        return in_array($cible, $this->transitionsPossibles(), true);
    }

    /**
     * Un statut final n'évolue plus.
     */
    public function estFinal(): bool
    {
        return $this->transitionsPossibles() === [];
    }

    /**
     * Le stock est réservé tant que la commande n'est pas annulée : c'est ce qui
     * décide s'il faut le rendre au catalogue lors d'une annulation.
     */
    public function reserveLeStock(): bool
    {
        return $this !== self::Cancelled;
    }
}
