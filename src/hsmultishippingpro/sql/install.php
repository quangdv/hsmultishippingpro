<?php
/**
 * Multi Shipping Pro for PrestaShop 1.7, 8 & 9
 *
 * @author    PrestaMonster
 * @copyright PrestaMonster
 * @license   http://opensource.org/licenses/afl-3.0.php  Academic Free License (AFL 3.0)
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

$sql = [];

$sql[] = 'CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . 'hsms_cart_state` (
    `id_cart` INT(10) UNSIGNED NOT NULL,
    `enabled` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
    `date_upd` DATETIME NOT NULL,
    PRIMARY KEY (`id_cart`)
) ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8mb4;';

$sql[] = 'CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . 'hsms_cart_allocation` (
    `id_hsms_cart_allocation` INT(10) UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_cart` INT(10) UNSIGNED NOT NULL,
    `id_product` INT(10) UNSIGNED NOT NULL,
    `id_product_attribute` INT(10) UNSIGNED NOT NULL DEFAULT 0,
    `id_customization` INT(10) UNSIGNED NOT NULL DEFAULT 0,
    `id_address_delivery` INT(10) UNSIGNED NOT NULL,
    `quantity` INT(10) UNSIGNED NOT NULL DEFAULT 1,
    `date_add` DATETIME NOT NULL,
    `date_upd` DATETIME NOT NULL,
    PRIMARY KEY (`id_hsms_cart_allocation`),
    UNIQUE KEY `idx_hsms_cart_item_addr` (`id_cart`, `id_product`, `id_product_attribute`, `id_customization`, `id_address_delivery`),
    KEY `idx_hsms_cart` (`id_cart`),
    KEY `idx_hsms_address` (`id_address_delivery`)
) ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8mb4;';

$sql[] = 'CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . 'hsms_cart_note` (
    `id_cart` INT(10) UNSIGNED NOT NULL,
    `id_address_delivery` INT(10) UNSIGNED NOT NULL,
    `note` TEXT NULL,
    `date_upd` DATETIME NOT NULL,
    PRIMARY KEY (`id_cart`, `id_address_delivery`)
) ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8mb4;';

foreach ($sql as $query) {
    if (!Db::getInstance()->execute($query)) {
        return false;
    }
}

return true;
