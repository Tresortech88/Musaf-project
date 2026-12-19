<?php
namespace App\Enums;

enum Role: string
{
    case Admin = 'admin';
    case Merchant = 'merchant';
    case Affiliate = 'affiliate';
    case Courier = 'courier';
    case Customer = 'customer';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrateur',
            self::Merchant => 'Commerçant',
            self::Affiliate => 'Affilié',
            self::Courier => 'Partenaire logistique',
            self::Customer => 'Client',
        };
    }
}
