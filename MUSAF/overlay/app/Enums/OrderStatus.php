<?php
namespace App\Enums;

enum OrderStatus: string
{
    case PendingPayment = 'PENDING_PAYMENT';
    case Confirmed = 'CONFIRMED';
    case Preparing = 'PREPARING';
    case ReadyForPickup = 'READY_FOR_PICKUP';
    case PickedUp = 'PICKED_UP';
    case OutForDelivery = 'OUT_FOR_DELIVERY';
    case Delivered = 'DELIVERED';
    case BalancePaid = 'BALANCE_PAID';
    case SaleCompleted = 'SALE_COMPLETED';
    case CommissionPending = 'COMMISSION_PENDING';
    case CommissionAvailable = 'COMMISSION_AVAILABLE';
    case Cancelled = 'CANCELLED';
    case DeliveryFailed = 'DELIVERY_FAILED';
    case Disputed = 'DISPUTED';

    public function label(): string
    {
        return match ($this) {
            self::PendingPayment => 'Acompte en attente',
            self::Confirmed => 'Commande confirmée',
            self::Preparing => 'En préparation',
            self::ReadyForPickup => 'Prêt pour collecte',
            self::PickedUp => 'Pris en charge',
            self::OutForDelivery => 'En livraison',
            self::Delivered => 'Livrée',
            self::BalancePaid => 'Solde payé',
            self::SaleCompleted => 'Vente réalisée',
            self::CommissionPending => 'Commission en attente',
            self::CommissionAvailable => 'Commission disponible',
            self::Cancelled => 'Annulée',
            self::DeliveryFailed => 'Livraison échouée',
            self::Disputed => 'En litige',
        };
    }

    /** @return list<self> */
    public function transitions(): array
    {
        return match ($this) {
            self::PendingPayment => [self::Confirmed, self::Cancelled],
            self::Confirmed => [self::Preparing, self::Cancelled, self::Disputed],
            self::Preparing => [self::ReadyForPickup, self::Cancelled, self::Disputed],
            self::ReadyForPickup => [self::PickedUp, self::Cancelled, self::Disputed],
            self::PickedUp => [self::OutForDelivery, self::Disputed],
            self::OutForDelivery => [self::Delivered, self::DeliveryFailed, self::Disputed],
            self::Delivered => [self::BalancePaid, self::Disputed],
            self::BalancePaid => [self::SaleCompleted, self::Disputed],
            self::SaleCompleted => [self::CommissionPending, self::Disputed],
            self::CommissionPending => [self::CommissionAvailable, self::Disputed],
            self::DeliveryFailed => [self::OutForDelivery, self::Cancelled, self::Disputed],
            self::CommissionAvailable, self::Cancelled, self::Disputed => [],
        };
    }

    public function canGoTo(self $to): bool
    {
        return in_array($to, $this->transitions(), true);
    }

    /** Qui a le droit de provoquer cette transition (un acteur null = système ou client par jeton). */
    public function allowedFor(Role $role): bool
    {
        if ($role === Role::Admin) {
            return true;
        }
        return match ($this) {
            self::Preparing, self::ReadyForPickup => $role === Role::Merchant,
            self::PickedUp, self::OutForDelivery, self::Delivered, self::DeliveryFailed => $role === Role::Courier,
            self::Cancelled, self::Disputed => $role === Role::Customer,
            default => false,
        };
    }

    public function colorClass(): string
    {
        return match ($this) {
            self::Delivered, self::BalancePaid, self::SaleCompleted, self::CommissionAvailable => 'green',
            self::Cancelled, self::DeliveryFailed, self::Disputed => 'red',
            self::PendingPayment, self::ReadyForPickup, self::CommissionPending => 'amber',
            default => 'blue',
        };
    }
}
