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

class HsMsAllocation
{
    /**
     * Get multi-shipping enabled flag for a cart.
     * Returns null when the customer has not explicitly toggled it yet.
     *
     * @param int $id_cart
     *
     * @return bool|null
     */
    public static function getCartState($id_cart)
    {
        $id_cart = (int) $id_cart;
        if ($id_cart <= 0) {
            return null;
        }

        $query = new DbQuery();
        $query->select('`enabled`');
        $query->from('hsms_cart_state');
        $query->where('`id_cart` = ' . $id_cart);
        $value = Db::getInstance()->getValue($query);
        if ($value === false || $value === null) {
            return null;
        }

        return (bool) $value;
    }

    /**
     * Persist multi-shipping enabled flag for a cart.
     *
     * @param int $id_cart
     * @param bool $enabled
     *
     * @return bool
     */
    public static function setCartState($id_cart, $enabled)
    {
        $id_cart = (int) $id_cart;
        if ($id_cart <= 0) {
            return false;
        }

        return (bool) Db::getInstance()->insert(
            'hsms_cart_state',
            [
                'id_cart' => $id_cart,
                'enabled' => $enabled ? 1 : 0,
                'date_upd' => pSQL(date('Y-m-d H:i:s')),
            ],
            false,
            true,
            Db::ON_DUPLICATE_KEY
        );
    }

    /**
     * Fetch all allocation rows for a cart ordered deterministically.
     *
     * @param int $id_cart
     *
     * @return array
     */
    public static function getByCart($id_cart)
    {
        $id_cart = (int) $id_cart;
        if ($id_cart <= 0) {
            return [];
        }

        $query = new DbQuery();
        $query->select('*');
        $query->from('hsms_cart_allocation');
        $query->where('`id_cart` = ' . $id_cart);
        $query->orderBy('`id_product` ASC, `id_product_attribute` ASC, `id_customization` ASC, `id_hsms_cart_allocation` ASC');

        $rows = Db::getInstance()->executeS($query);

        return is_array($rows) ? $rows : [];
    }

    /**
     * Insert or accumulate quantity for a specific cart item and address.
     *
     * @param int $id_cart
     * @param int $id_product
     * @param int $id_product_attribute
     * @param int $id_customization
     * @param int $id_address_delivery
     * @param int $quantity
     *
     * @return bool
     */
    public static function upsert($id_cart, $id_product, $id_product_attribute, $id_customization, $id_address_delivery, $quantity)
    {
        $id_cart = (int) $id_cart;
        $id_product = (int) $id_product;
        $id_product_attribute = (int) $id_product_attribute;
        $id_customization = (int) $id_customization;
        $id_address_delivery = (int) $id_address_delivery;
        $quantity = (int) $quantity;

        if ($id_cart <= 0 || $id_product <= 0 || $id_address_delivery <= 0 || $quantity <= 0) {
            return false;
        }

        $now = pSQL(date('Y-m-d H:i:s'));
        $where = '`id_cart` = ' . $id_cart
            . ' AND `id_product` = ' . $id_product
            . ' AND `id_product_attribute` = ' . $id_product_attribute
            . ' AND `id_customization` = ' . $id_customization
            . ' AND `id_address_delivery` = ' . $id_address_delivery;

        $query = new DbQuery();
        $query->select('`id_hsms_cart_allocation`');
        $query->from('hsms_cart_allocation');
        $query->where($where);
        $existing_id = (int) Db::getInstance()->getValue($query);

        if ($existing_id > 0) {
            return (bool) Db::getInstance()->update(
                'hsms_cart_allocation',
                [
                    'quantity' => $quantity,
                    'date_upd' => $now,
                ],
                '`id_hsms_cart_allocation` = ' . $existing_id
            );
        }

        return (bool) Db::getInstance()->insert(
            'hsms_cart_allocation',
            [
                'id_cart' => $id_cart,
                'id_product' => $id_product,
                'id_product_attribute' => $id_product_attribute,
                'id_customization' => $id_customization,
                'id_address_delivery' => $id_address_delivery,
                'quantity' => $quantity,
                'date_add' => $now,
                'date_upd' => $now,
            ]
        );
    }

    /**
     * Add quantity to an existing allocation row or insert it.
     *
     * @param int $id_cart
     * @param int $id_product
     * @param int $id_product_attribute
     * @param int $id_customization
     * @param int $id_address_delivery
     * @param int $delta
     *
     * @return bool
     */
    public static function addQuantity($id_cart, $id_product, $id_product_attribute, $id_customization, $id_address_delivery, $delta)
    {
        $id_cart = (int) $id_cart;
        $id_product = (int) $id_product;
        $id_product_attribute = (int) $id_product_attribute;
        $id_customization = (int) $id_customization;
        $id_address_delivery = (int) $id_address_delivery;
        $delta = (int) $delta;

        if ($id_cart <= 0 || $id_product <= 0 || $id_address_delivery <= 0 || $delta <= 0) {
            return false;
        }

        $now = pSQL(date('Y-m-d H:i:s'));
        $where = '`id_cart` = ' . $id_cart
            . ' AND `id_product` = ' . $id_product
            . ' AND `id_product_attribute` = ' . $id_product_attribute
            . ' AND `id_customization` = ' . $id_customization
            . ' AND `id_address_delivery` = ' . $id_address_delivery;

        $query = new DbQuery();
        $query->select('`id_hsms_cart_allocation`');
        $query->from('hsms_cart_allocation');
        $query->where($where);
        $existing_id = (int) Db::getInstance()->getValue($query);

        if ($existing_id > 0) {
            return (bool) Db::getInstance()->update(
                'hsms_cart_allocation',
                [
                    'quantity' => ['type' => 'sql', 'value' => '`quantity` + ' . $delta],
                    'date_upd' => $now,
                ],
                '`id_hsms_cart_allocation` = ' . $existing_id
            );
        }

        return (bool) Db::getInstance()->insert(
            'hsms_cart_allocation',
            [
                'id_cart' => $id_cart,
                'id_product' => $id_product,
                'id_product_attribute' => $id_product_attribute,
                'id_customization' => $id_customization,
                'id_address_delivery' => $id_address_delivery,
                'quantity' => $delta,
                'date_add' => $now,
                'date_upd' => $now,
            ]
        );
    }

    /**
     * Update quantity by primary key.
     *
     * @param int $id_allocation
     * @param int $quantity
     *
     * @return bool
     */
    public static function updateQuantityById($id_allocation, $quantity)
    {
        $id_allocation = (int) $id_allocation;
        $quantity = (int) $quantity;

        if ($id_allocation <= 0) {
            return false;
        }

        if ($quantity <= 0) {
            return self::deleteById($id_allocation);
        }

        return (bool) Db::getInstance()->update(
            'hsms_cart_allocation',
            [
                'quantity' => $quantity,
                'date_upd' => pSQL(date('Y-m-d H:i:s')),
            ],
            '`id_hsms_cart_allocation` = ' . $id_allocation
        );
    }

    /**
     * Delete a single allocation row by primary key.
     *
     * @param int $id_allocation
     *
     * @return bool
     */
    public static function deleteById($id_allocation)
    {
        $id_allocation = (int) $id_allocation;
        if ($id_allocation <= 0) {
            return false;
        }

        return (bool) Db::getInstance()->delete('hsms_cart_allocation', '`id_hsms_cart_allocation` = ' . $id_allocation);
    }

    /**
     * Delete all allocation rows for a cart.
     *
     * @param int $id_cart
     *
     * @return bool
     */
    public static function deleteByCart($id_cart)
    {
        $id_cart = (int) $id_cart;
        if ($id_cart <= 0) {
            return false;
        }

        return (bool) Db::getInstance()->delete('hsms_cart_allocation', '`id_cart` = ' . $id_cart);
    }

    /**
     * Track whether the note table check has run in this request.
     *
     * @var bool
     */
    private static $note_table_ensured = false;

    /**
     * Ensure hsms_cart_note table exists (supports upgrading existing installs seamlessly).
     *
     * @return bool
     */
    public static function ensureNoteTable()
    {
        if (self::$note_table_ensured) {
            return true;
        }

        $sql = 'CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . 'hsms_cart_note` (
                    `id_cart` INT(10) UNSIGNED NOT NULL,
                    `id_address_delivery` INT(10) UNSIGNED NOT NULL,
                    `note` TEXT NULL,
                    `date_upd` DATETIME NOT NULL,
                    PRIMARY KEY (`id_cart`, `id_address_delivery`)
                ) ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8mb4;';

        $ok = (bool) Db::getInstance()->execute($sql);
        if ($ok) {
            self::$note_table_ensured = true;
        }

        return $ok;
    }

    /**
     * Save or remove a delivery note for a specific cart and address.
     *
     * @param int $id_cart
     * @param int $id_address_delivery
     * @param string $note
     *
     * @return bool
     */
    public static function saveNote($id_cart, $id_address_delivery, $note)
    {
        $id_cart = (int) $id_cart;
        $id_address_delivery = (int) $id_address_delivery;
        if ($id_cart <= 0 || $id_address_delivery <= 0) {
            return false;
        }

        self::ensureNoteTable();
        $clean_note = trim((string) $note);
        if ($clean_note === '') {
            return (bool) Db::getInstance()->delete(
                'hsms_cart_note',
                '`id_cart` = ' . $id_cart . ' AND `id_address_delivery` = ' . $id_address_delivery
            );
        }

        if (function_exists('mb_substr')) {
            $clean_note = mb_substr($clean_note, 0, 1000, 'UTF-8');
        } else {
            $clean_note = substr($clean_note, 0, 1000);
        }

        return (bool) Db::getInstance()->insert(
            'hsms_cart_note',
            [
                'id_cart' => $id_cart,
                'id_address_delivery' => $id_address_delivery,
                'note' => pSQL($clean_note),
                'date_upd' => pSQL(date('Y-m-d H:i:s')),
            ],
            false,
            true,
            Db::ON_DUPLICATE_KEY
        );
    }

    /**
     * Fetch a single delivery note for a cart and address.
     *
     * @param int $id_cart
     * @param int $id_address_delivery
     *
     * @return string
     */
    public static function getNote($id_cart, $id_address_delivery)
    {
        $id_cart = (int) $id_cart;
        $id_address_delivery = (int) $id_address_delivery;
        if ($id_cart <= 0 || $id_address_delivery <= 0) {
            return '';
        }

        self::ensureNoteTable();
        $query = new DbQuery();
        $query->select('`note`');
        $query->from('hsms_cart_note');
        $query->where('`id_cart` = ' . $id_cart . ' AND `id_address_delivery` = ' . $id_address_delivery);
        $value = Db::getInstance()->getValue($query);

        return ($value !== false && $value !== null) ? (string) $value : '';
    }

    /**
     * Fetch all delivery notes for a cart keyed by id_address_delivery.
     *
     * @param int $id_cart
     *
     * @return array
     */
    public static function getNotesByCart($id_cart)
    {
        $id_cart = (int) $id_cart;
        if ($id_cart <= 0) {
            return [];
        }

        self::ensureNoteTable();
        $query = new DbQuery();
        $query->select('`id_address_delivery`, `note`');
        $query->from('hsms_cart_note');
        $query->where('`id_cart` = ' . $id_cart);
        $rows = Db::getInstance()->executeS($query);
        if (!is_array($rows)) {
            return [];
        }

        $notes = [];
        foreach ($rows as $row) {
            $notes[(int) $row['id_address_delivery']] = (string) $row['note'];
        }

        return $notes;
    }

    /**
     * Delete all allocations and state when a cart is deleted.
     *
     * @param int $id_cart
     *
     * @return bool
     */
    public static function clearCart($id_cart)
    {
        $id_cart = (int) $id_cart;
        if ($id_cart <= 0) {
            return false;
        }

        Db::getInstance()->delete('hsms_cart_allocation', '`id_cart` = ' . $id_cart);
        Db::getInstance()->delete('hsms_cart_state', '`id_cart` = ' . $id_cart);
        if (self::ensureNoteTable()) {
            Db::getInstance()->delete('hsms_cart_note', '`id_cart` = ' . $id_cart);
        }

        return true;
    }

    /**
     * Duplicate allocations and state when PrestaShop duplicates a cart.
     *
     * @param int $old_cart_id
     * @param int $new_cart_id
     *
     * @return bool
     */
    public static function duplicateCart($old_cart_id, $new_cart_id)
    {
        $old_cart_id = (int) $old_cart_id;
        $new_cart_id = (int) $new_cart_id;
        if ($old_cart_id <= 0 || $new_cart_id <= 0 || $old_cart_id === $new_cart_id) {
            return false;
        }

        $state = self::getCartState($old_cart_id);
        if ($state !== null) {
            self::setCartState($new_cart_id, $state);
        }

        $rows = self::getByCart($old_cart_id);
        foreach ($rows as $row) {
            self::upsert(
                $new_cart_id,
                (int) $row['id_product'],
                (int) $row['id_product_attribute'],
                (int) $row['id_customization'],
                (int) $row['id_address_delivery'],
                (int) $row['quantity']
            );
        }

        $notes = self::getNotesByCart($old_cart_id);
        foreach ($notes as $id_addr => $note_text) {
            self::saveNote($new_cart_id, (int) $id_addr, $note_text);
        }

        return true;
    }

    /**
     * Count distinct delivery addresses used by a cart's allocations.
     *
     * @param int $id_cart
     *
     * @return int
     */
    public static function countDistinctAddresses($id_cart)
    {
        $id_cart = (int) $id_cart;
        if ($id_cart <= 0) {
            return 0;
        }

        $query = new DbQuery();
        $query->select('COUNT(DISTINCT `id_address_delivery`)');
        $query->from('hsms_cart_allocation');
        $query->where('`id_cart` = ' . $id_cart . ' AND `quantity` > 0');

        return (int) Db::getInstance()->getValue($query);
    }

    /**
     * Return distinct delivery address IDs for a cart.
     *
     * @param int $id_cart
     *
     * @return int[]
     */
    public static function getDistinctAddressIds($id_cart)
    {
        $id_cart = (int) $id_cart;
        if ($id_cart <= 0) {
            return [];
        }

        $query = new DbQuery();
        $query->select('DISTINCT `id_address_delivery`');
        $query->from('hsms_cart_allocation');
        $query->where('`id_cart` = ' . $id_cart . ' AND `quantity` > 0');
        $query->orderBy('`id_address_delivery` ASC');

        $rows = Db::getInstance()->executeS($query);
        if (!is_array($rows)) {
            return [];
        }

        $ids = [];
        foreach ($rows as $row) {
            $id = (int) $row['id_address_delivery'];
            if ($id > 0) {
                $ids[] = $id;
            }
        }

        return $ids;
    }

    /**
     * Build a deterministic composite key for a cart line item.
     *
     * @param int $id_product
     * @param int $id_product_attribute
     * @param int $id_customization
     *
     * @return string
     */
    public static function makeItemKey($id_product, $id_product_attribute = 0, $id_customization = 0)
    {
        return (int) $id_product . ':' . (int) $id_product_attribute . ':' . (int) $id_customization;
    }
}
