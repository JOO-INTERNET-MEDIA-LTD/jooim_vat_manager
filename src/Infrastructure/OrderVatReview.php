<?php

namespace Joobox\VatManager\Infrastructure;

use Db;
use Order;

final class OrderVatReview
{
    public const TABLE = 'jooim_vat_order_review';

    public static function schema(): string
    {
        return 'CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . self::TABLE . '` (
            id_shop INT UNSIGNED NOT NULL, id_order INT UNSIGNED NOT NULL,
            id_employee INT UNSIGNED NOT NULL, reviewed_at DATETIME NOT NULL,
            PRIMARY KEY (id_shop, id_order)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4';
    }

    public static function reviewedAt(Order $order): ?string
    {
        $date = Db::getInstance()->getValue('SELECT reviewed_at FROM `' . _DB_PREFIX_ . self::TABLE . '` WHERE id_shop = '
            . (int) $order->id_shop . ' AND id_order = ' . (int) $order->id, false);
        return is_string($date) && $date !== '' ? $date : null;
    }

    public static function markReviewed(Order $order, int $employee): bool
    {
        return Db::getInstance()->execute('INSERT INTO `' . _DB_PREFIX_ . self::TABLE . '` (id_shop, id_order, id_employee, reviewed_at)
            SELECT id_shop, id_order, ' . $employee . ', UTC_TIMESTAMP()
            FROM `' . _DB_PREFIX_ . 'jooim_vat_checkout_audit` WHERE id_shop = ' . (int) $order->id_shop
            . ' AND id_cart = ' . (int) $order->id_cart . ' AND id_order = ' . (int) $order->id
            . ' ON DUPLICATE KEY UPDATE reviewed_at = reviewed_at');
    }
}
