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
$sql[] = 'DROP TABLE IF EXISTS `' . _DB_PREFIX_ . 'hsms_cart_note`;';
$sql[] = 'DROP TABLE IF EXISTS `' . _DB_PREFIX_ . 'hsms_cart_allocation`;';
$sql[] = 'DROP TABLE IF EXISTS `' . _DB_PREFIX_ . 'hsms_cart_state`;';

foreach ($sql as $query) {
    if (!Db::getInstance()->execute($query)) {
        return false;
    }
}

return true;
