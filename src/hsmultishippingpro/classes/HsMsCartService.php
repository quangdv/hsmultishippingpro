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

require_once __DIR__ . '/HsMsAllocation.php';

class HsMsCartService
{
    /**
     * Prevent re-entrant recursion when Cart override delegates back into core.
     *
     * @var array
     */
    private static $package_list_guard = [];

    /**
     * Temporarily suspend automatic sync during atomic cart updates (duplicate/adjust).
     *
     * @var bool
     */
    private static $sync_suspended = false;

    /**
     * Cache of built package lists keyed by cart ID.
     *
     * @var array
     */
    private static $package_list_cache = [];

    /**
     * Check whether the module is globally enabled.
     *
     * @return bool
     */
    public static function isGlobalEnabled()
    {
        return (bool) Configuration::get('HSMS_ENABLED');
    }

    /**
     * Check whether multi-shipping mode is toggled ON for this cart.
     *
     * @param Cart|null $cart
     *
     * @return bool
     */
    public static function isCartEnabled($cart)
    {
        if (!self::isGlobalEnabled() || !($cart instanceof Cart) || (int) $cart->id <= 0) {
            return false;
        }

        $state = HsMsAllocation::getCartState((int) $cart->id);
        if ($state !== null) {
            return $state;
        }

        return (bool) Configuration::get('HSMS_DEFAULT_CHECKED');
    }

    /**
     * Determine whether this cart currently ships to multiple addresses.
     * Used by Cart::isMultiAddressDelivery().
     *
     * @param Cart|null $cart
     *
     * @return bool
     */
    public static function isCartMultiShipping($cart)
    {
        if (!self::isCartEnabled($cart) || (int) $cart->id_customer <= 0) {
            return false;
        }

        return HsMsAllocation::countDistinctAddresses((int) $cart->id) > 1;
    }

    /**
     * Clear in-memory package list cache for a cart.
     *
     * @param int $id_cart
     */
    public static function clearCache($id_cart = 0)
    {
        $id_cart = (int) $id_cart;
        if ($id_cart > 0) {
            unset(self::$package_list_cache[$id_cart]);
        } else {
            self::$package_list_cache = [];
        }
    }

    /**
     * Return valid non-deleted customer address IDs.
     *
     * @param int $id_customer
     *
     * @return int[]
     */
    public static function getValidCustomerAddressIds($id_customer)
    {
        $id_customer = (int) $id_customer;
        if ($id_customer <= 0) {
            return [];
        }

        $query = new DbQuery();
        $query->select('`id_address`');
        $query->from('address');
        $query->where('`id_customer` = ' . $id_customer . ' AND `deleted` = 0 AND `active` = 1');
        $query->orderBy('`id_address` ASC');
        $rows = Db::getInstance()->executeS($query);
        if (!is_array($rows)) {
            return [];
        }

        $ids = [];
        foreach ($rows as $row) {
            $ids[] = (int) $row['id_address'];
        }

        return $ids;
    }

    /**
     * Pick a safe default delivery address ID for a cart.
     *
     * @param Cart $cart
     * @param int[] $valid_address_ids
     *
     * @return int
     */
    public static function resolveDefaultAddressId(Cart $cart, array $valid_address_ids = [])
    {
        if (empty($valid_address_ids)) {
            $valid_address_ids = self::getValidCustomerAddressIds((int) $cart->id_customer);
        }
        if (empty($valid_address_ids)) {
            return 0;
        }

        $current = (int) $cart->id_address_delivery;
        if ($current > 0 && in_array($current, $valid_address_ids, true)) {
            return $current;
        }

        return (int) $valid_address_ids[0];
    }

    /**
     * Reconcile allocation rows against the actual products in the cart and valid customer addresses.
     * Guarantee: for every non-deleted cart item, SUM(alloc.quantity) === cart item quantity.
     *
     * @param Cart $cart
     *
     * @return array Reconciled allocation rows
     */
    public static function syncCartAllocations(Cart $cart)
    {
        if (self::$sync_suspended) {
            return HsMsAllocation::getByCart((int) $cart->id);
        }

        $id_cart = (int) $cart->id;
        $id_customer = (int) $cart->id_customer;
        if ($id_cart <= 0 || $id_customer <= 0) {
            return [];
        }

        $valid_address_ids = self::getValidCustomerAddressIds($id_customer);
        if (empty($valid_address_ids)) {
            HsMsAllocation::deleteByCart($id_cart);

            return [];
        }

        $default_address_id = self::resolveDefaultAddressId($cart, $valid_address_ids);
        $products = $cart->getProducts(false, false, null, true);
        if (!is_array($products) || empty($products)) {
            HsMsAllocation::deleteByCart($id_cart);

            return [];
        }

        // Aggregate cart items by (id_product, id_product_attribute, id_customization).
        // Some PS versions can return multiple rows for the same item if cart_product had legacy addresses.
        $cart_items = [];
        foreach ($products as $product) {
            $id_product = (int) $product['id_product'];
            $id_product_attribute = isset($product['id_product_attribute']) ? (int) $product['id_product_attribute'] : 0;
            $id_customization = isset($product['id_customization']) ? (int) $product['id_customization'] : 0;
            $qty = isset($product['cart_quantity']) ? (int) $product['cart_quantity'] : (int) $product['quantity'];
            if ($id_product <= 0 || $qty <= 0) {
                continue;
            }

            $key = HsMsAllocation::makeItemKey($id_product, $id_product_attribute, $id_customization);
            if (!isset($cart_items[$key])) {
                $cart_items[$key] = [
                    'id_product' => $id_product,
                    'id_product_attribute' => $id_product_attribute,
                    'id_customization' => $id_customization,
                    'quantity' => 0,
                ];
            }
            $cart_items[$key]['quantity'] += $qty;
        }

        $existing_rows = HsMsAllocation::getByCart($id_cart);
        $grouped = [];

        foreach ($existing_rows as $row) {
            $key = HsMsAllocation::makeItemKey(
                (int) $row['id_product'],
                (int) $row['id_product_attribute'],
                (int) $row['id_customization']
            );
            $id_addr = (int) $row['id_address_delivery'];

            if (!isset($cart_items[$key]) || !in_array($id_addr, $valid_address_ids, true) || (int) $row['quantity'] <= 0) {
                HsMsAllocation::deleteById((int) $row['id_hsms_cart_allocation']);
                continue;
            }

            if (!isset($grouped[$key])) {
                $grouped[$key] = [];
            }
            $grouped[$key][] = $row;
        }

        $changed = false;
        foreach ($cart_items as $key => $item) {
            $target_qty = (int) $item['quantity'];
            $item_rows = isset($grouped[$key]) ? $grouped[$key] : [];

            if (empty($item_rows)) {
                HsMsAllocation::upsert(
                    $id_cart,
                    $item['id_product'],
                    $item['id_product_attribute'],
                    $item['id_customization'],
                    $default_address_id,
                    $target_qty
                );
                $changed = true;
                continue;
            }

            $allocated_qty = 0;
            foreach ($item_rows as $row) {
                $allocated_qty += (int) $row['quantity'];
            }

            if ($allocated_qty < $target_qty) {
                $delta = $target_qty - $allocated_qty;
                $first_row = $item_rows[0];
                HsMsAllocation::updateQuantityById(
                    (int) $first_row['id_hsms_cart_allocation'],
                    (int) $first_row['quantity'] + $delta
                );
                $changed = true;
            } elseif ($allocated_qty > $target_qty) {
                $excess = $allocated_qty - $target_qty;
                for ($i = count($item_rows) - 1; $i >= 0 && $excess > 0; --$i) {
                    $row = $item_rows[$i];
                    $row_qty = (int) $row['quantity'];
                    $reduce = min($row_qty, $excess);
                    HsMsAllocation::updateQuantityById((int) $row['id_hsms_cart_allocation'], $row_qty - $reduce);
                    $excess -= $reduce;
                }
                $changed = true;
            }
        }

        if ($changed) {
            self::clearCache($id_cart);
        }

        return HsMsAllocation::getByCart($id_cart);
    }

    /**
     * Keep cart.id_address_delivery aligned with the first allocated address so core validation passes.
     *
     * @param Cart $cart
     */
    public static function syncPrimaryCartAddress(Cart $cart)
    {
        $address_ids = HsMsAllocation::getDistinctAddressIds((int) $cart->id);
        if (empty($address_ids)) {
            return;
        }

        if (!in_array((int) $cart->id_address_delivery, $address_ids, true)) {
            $cart->id_address_delivery = (int) $address_ids[0];
            $cart->update();
        }
    }

    /**
     * Move an allocation row to a new delivery address (merging if target already exists).
     *
     * @param Cart $cart
     * @param int $id_allocation
     * @param int $new_address_id
     *
     * @return array
     */
    public static function changeAllocationAddress(Cart $cart, $id_allocation, $new_address_id)
    {
        $id_allocation = (int) $id_allocation;
        $new_address_id = (int) $new_address_id;
        $id_cart = (int) $cart->id;
        $id_customer = (int) $cart->id_customer;

        if ($id_customer <= 0 || !Customer::customerHasAddress($id_customer, $new_address_id)) {
            return ['success' => false, 'error_code' => 'invalid_delivery_address'];
        }

        $rows = self::syncCartAllocations($cart);
        $source = null;
        foreach ($rows as $row) {
            if ((int) $row['id_hsms_cart_allocation'] === $id_allocation) {
                $source = $row;
                break;
            }
        }

        if (!$source) {
            return ['success' => false, 'error_code' => 'allocation_not_found'];
        }

        $old_address_id = (int) $source['id_address_delivery'];
        if ($old_address_id === $new_address_id) {
            return ['success' => true];
        }

        // Check if target address already has a row for the same product line
        $target = null;
        foreach ($rows as $row) {
            if (
                (int) $row['id_product'] === (int) $source['id_product']
                && (int) $row['id_product_attribute'] === (int) $source['id_product_attribute']
                && (int) $row['id_customization'] === (int) $source['id_customization']
                && (int) $row['id_address_delivery'] === $new_address_id
            ) {
                $target = $row;
                break;
            }
        }

        if ($target) {
            HsMsAllocation::updateQuantityById(
                (int) $target['id_hsms_cart_allocation'],
                (int) $target['quantity'] + (int) $source['quantity']
            );
            HsMsAllocation::deleteById($id_allocation);
        } else {
            Db::getInstance()->update(
                'hsms_cart_allocation',
                [
                    'id_address_delivery' => $new_address_id,
                    'date_upd' => pSQL(date('Y-m-d H:i:s')),
                ],
                '`id_hsms_cart_allocation` = ' . $id_allocation . ' AND `id_cart` = ' . $id_cart
            );
        }

        self::afterAllocationChanged($cart);

        return ['success' => true];
    }

    /**
     * Split units off an existing allocation row to another customer delivery address.
     *
     * @param Cart $cart
     * @param int $id_allocation
     * @param int $target_address_id
     * @param int $split_qty
     *
     * @return array
     */
    public static function splitAllocation(Cart $cart, $id_allocation, $target_address_id = 0, $split_qty = 1)
    {
        if (!Configuration::get('HSMS_SHOW_SPLIT_BUTTON')) {
            return ['success' => false, 'error_code' => 'quantity_splitting_disabled'];
        }

        $id_allocation = (int) $id_allocation;
        $target_address_id = (int) $target_address_id;
        $split_qty = max(1, (int) $split_qty);
        $id_customer = (int) $cart->id_customer;
        $id_cart = (int) $cart->id;

        $valid_address_ids = self::getValidCustomerAddressIds($id_customer);
        if (count($valid_address_ids) < 2) {
            return ['success' => false, 'error_code' => 'add_second_address_before_split'];
        }

        $rows = self::syncCartAllocations($cart);
        $source = null;
        foreach ($rows as $row) {
            if ((int) $row['id_hsms_cart_allocation'] === $id_allocation) {
                $source = $row;
                break;
            }
        }

        if (!$source) {
            return ['success' => false, 'error_code' => 'allocation_not_found'];
        }

        $source_qty = (int) $source['quantity'];
        if ($source_qty < 2 || $split_qty >= $source_qty) {
            return ['success' => false, 'error_code' => 'min_quantity_to_split'];
        }

        // Collect addresses already used by this product line
        $used_addresses = [];
        foreach ($rows as $row) {
            if (
                (int) $row['id_product'] === (int) $source['id_product']
                && (int) $row['id_product_attribute'] === (int) $source['id_product_attribute']
                && (int) $row['id_customization'] === (int) $source['id_customization']
            ) {
                $used_addresses[] = (int) $row['id_address_delivery'];
            }
        }

        if ($target_address_id <= 0 || !in_array($target_address_id, $valid_address_ids, true) || $target_address_id === (int) $source['id_address_delivery']) {
            $target_address_id = 0;
            foreach ($valid_address_ids as $candidate) {
                if (!in_array($candidate, $used_addresses, true)) {
                    $target_address_id = $candidate;
                    break;
                }
            }
            if ($target_address_id <= 0) {
                return ['success' => false, 'error_code' => 'all_addresses_assigned_split'];
            }
        }

        HsMsAllocation::updateQuantityById($id_allocation, $source_qty - $split_qty);
        HsMsAllocation::addQuantity(
            $id_cart,
            (int) $source['id_product'],
            (int) $source['id_product_attribute'],
            (int) $source['id_customization'],
            $target_address_id,
            $split_qty
        );

        self::afterAllocationChanged($cart);

        return ['success' => true];
    }

    /**
     * Match PS 1.6 "Ship to multiple addresses" (-2) behavior:
     * duplicate the product onto the next unused customer delivery address with quantity 1
     * by adding 1 unit to the cart (respecting PrestaShop stock checks).
     *
     * @param Cart $cart
     * @param int $id_allocation
     * @param int $target_address_id
     *
     * @return array
     */
    public static function duplicateAllocationToAddress(Cart $cart, $id_allocation, $target_address_id = 0)
    {
        if (!Configuration::get('HSMS_SHOW_SPLIT_BUTTON')) {
            return ['success' => false, 'error_code' => 'multi_address_splitting_disabled'];
        }

        $id_allocation = (int) $id_allocation;
        $target_address_id = (int) $target_address_id;
        $id_customer = (int) $cart->id_customer;
        $id_cart = (int) $cart->id;

        $valid_address_ids = self::getValidCustomerAddressIds($id_customer);
        if (count($valid_address_ids) < 2) {
            return ['success' => false, 'error_code' => 'add_second_address_first'];
        }

        $rows = self::syncCartAllocations($cart);
        $source = null;
        foreach ($rows as $row) {
            if ((int) $row['id_hsms_cart_allocation'] === $id_allocation) {
                $source = $row;
                break;
            }
        }

        if (!$source) {
            return ['success' => false, 'error_code' => 'allocation_not_found'];
        }

        $id_product = (int) $source['id_product'];
        $id_product_attribute = (int) $source['id_product_attribute'];
        $id_customization = (int) $source['id_customization'];

        $used_addresses = [];
        foreach ($rows as $row) {
            if (
                (int) $row['id_product'] === $id_product
                && (int) $row['id_product_attribute'] === $id_product_attribute
                && (int) $row['id_customization'] === $id_customization
            ) {
                $used_addresses[] = (int) $row['id_address_delivery'];
            }
        }

        if ($target_address_id <= 0 || !in_array($target_address_id, $valid_address_ids, true) || in_array($target_address_id, $used_addresses, true)) {
            $target_address_id = 0;
            foreach ($valid_address_ids as $candidate) {
                if (!in_array($candidate, $used_addresses, true)) {
                    $target_address_id = $candidate;
                    break;
                }
            }
            if ($target_address_id <= 0) {
                return ['success' => false, 'error_code' => 'all_addresses_assigned_duplicate'];
            }
        }

        // Add 1 unit to the cart via PrestaShop core (checks stock, active status, etc.)
        // Suspend actionCartSave sync so the +1 delta is assigned exclusively to $target_address_id.
        self::$sync_suspended = true;
        try {
            $added = $cart->updateQty(
                1,
                $id_product,
                $id_product_attribute > 0 ? $id_product_attribute : null,
                $id_customization > 0 ? $id_customization : false,
                'up',
                (int) $cart->id_address_delivery
            );
        } finally {
            self::$sync_suspended = false;
        }

        if (!$added || $added === -1) {
            return ['success' => false, 'error_code' => 'not_enough_stock_additional'];
        }

        // Insert the new row directly before any sync runs so the existing row keeps its quantity.
        HsMsAllocation::upsert(
            $id_cart,
            $id_product,
            $id_product_attribute,
            $id_customization,
            $target_address_id,
            1
        );

        self::afterAllocationChanged($cart);

        return ['success' => true];
    }

    /**
     * Adjust an allocation row's quantity directly by updating the underlying cart quantity
     * (matches PS 1.6 Step 3 +/- quantity controls).
     *
     * @param Cart $cart
     * @param int $id_allocation
     * @param int $new_qty
     *
     * @return array
     */
    public static function adjustRowCartQuantity(Cart $cart, $id_allocation, $new_qty)
    {
        $id_allocation = (int) $id_allocation;
        $new_qty = (int) $new_qty;
        $id_cart = (int) $cart->id;

        $rows = self::syncCartAllocations($cart);
        $target = null;
        foreach ($rows as $row) {
            if ((int) $row['id_hsms_cart_allocation'] === $id_allocation) {
                $target = $row;
                break;
            }
        }

        if (!$target) {
            return ['success' => false, 'error_code' => 'allocation_not_found'];
        }

        $old_qty = (int) $target['quantity'];
        $delta = $new_qty - $old_qty;
        if ($delta === 0) {
            return ['success' => true];
        }

        $id_product = (int) $target['id_product'];
        $id_product_attribute = (int) $target['id_product_attribute'];
        $id_customization = (int) $target['id_customization'];

        $siblings = [];
        foreach ($rows as $row) {
            if (
                (int) $row['id_hsms_cart_allocation'] !== $id_allocation
                && (int) $row['id_product'] === $id_product
                && (int) $row['id_product_attribute'] === $id_product_attribute
                && (int) $row['id_customization'] === $id_customization
            ) {
                $siblings[] = $row;
            }
        }

        if ($new_qty < 1) {
            if (empty($siblings)) {
                return ['success' => false, 'error_code' => 'quantity_min_one'];
            }
            $reduce_qty = $old_qty;
            self::$sync_suspended = true;
            try {
                $updated = $cart->updateQty(
                    $reduce_qty,
                    $id_product,
                    $id_product_attribute > 0 ? $id_product_attribute : null,
                    $id_customization > 0 ? $id_customization : false,
                    'down',
                    (int) $cart->id_address_delivery
                );
            } finally {
                self::$sync_suspended = false;
            }
            if (!$updated) {
                return ['success' => false, 'error_code' => 'could_not_decrease_quantity'];
            }
            HsMsAllocation::deleteById($id_allocation);
            self::afterAllocationChanged($cart);

            return ['success' => true];
        }

        $operator = ($delta > 0) ? 'up' : 'down';
        $abs_delta = abs($delta);
        self::$sync_suspended = true;
        try {
            $updated = $cart->updateQty(
                $abs_delta,
                $id_product,
                $id_product_attribute > 0 ? $id_product_attribute : null,
                $id_customization > 0 ? $id_customization : false,
                $operator,
                (int) $cart->id_address_delivery
            );
        } finally {
            self::$sync_suspended = false;
        }

        if (!$updated || $updated === -1) {
            return ['success' => false, 'error_code' => 'requested_quantity_out_of_stock'];
        }

        // Update the targeted allocation row BEFORE sync so the delta stays on this exact address.
        HsMsAllocation::updateQuantityById($id_allocation, $new_qty);
        self::afterAllocationChanged($cart);

        return ['success' => true];
    }

    /**
     * Update the quantity of a split allocation row while preserving the item's total cart quantity.
     *
     * @param Cart $cart
     * @param int $id_allocation
     * @param int $new_qty
     *
     * @return array
     */
    public static function updateAllocationQuantity(Cart $cart, $id_allocation, $new_qty)
    {
        $id_allocation = (int) $id_allocation;
        $new_qty = (int) $new_qty;
        if ($new_qty < 1) {
            return ['success' => false, 'error_code' => 'quantity_min_one'];
        }

        $rows = self::syncCartAllocations($cart);
        $target = null;
        foreach ($rows as $row) {
            if ((int) $row['id_hsms_cart_allocation'] === $id_allocation) {
                $target = $row;
                break;
            }
        }

        if (!$target) {
            return ['success' => false, 'error_code' => 'allocation_not_found'];
        }

        $siblings = [];
        $total_qty = 0;
        foreach ($rows as $row) {
            if (
                (int) $row['id_product'] === (int) $target['id_product']
                && (int) $row['id_product_attribute'] === (int) $target['id_product_attribute']
                && (int) $row['id_customization'] === (int) $target['id_customization']
            ) {
                $total_qty += (int) $row['quantity'];
                if ((int) $row['id_hsms_cart_allocation'] !== $id_allocation) {
                    $siblings[] = $row;
                }
            }
        }

        if (empty($siblings)) {
            return ['success' => true];
        }

        $max_allowed = $total_qty - count($siblings);
        if ($new_qty > $max_allowed) {
            return ['success' => false, 'error_code' => 'quantity_exceeds_available'];
        }

        $old_qty = (int) $target['quantity'];
        $diff = $new_qty - $old_qty;
        if ($diff === 0) {
            return ['success' => true];
        }

        HsMsAllocation::updateQuantityById($id_allocation, $new_qty);

        if ($diff < 0) {
            // Give freed units to first sibling
            $first_sibling = $siblings[0];
            HsMsAllocation::updateQuantityById(
                (int) $first_sibling['id_hsms_cart_allocation'],
                (int) $first_sibling['quantity'] + abs($diff)
            );
        } else {
            // Take needed units from sibling(s), leaving at least 1 on each sibling
            $remaining = $diff;
            foreach ($siblings as $sibling) {
                if ($remaining <= 0) {
                    break;
                }
                $avail = (int) $sibling['quantity'] - 1;
                if ($avail > 0) {
                    $take = min($avail, $remaining);
                    HsMsAllocation::updateQuantityById(
                        (int) $sibling['id_hsms_cart_allocation'],
                        (int) $sibling['quantity'] - $take
                    );
                    $remaining -= $take;
                }
            }
        }

        self::afterAllocationChanged($cart);

        return ['success' => true];
    }

    /**
     * Remove a split allocation row and return its units to the first remaining sibling row.
     *
     * @param Cart $cart
     * @param int $id_allocation
     *
     * @return array
     */
    public static function removeAllocation(Cart $cart, $id_allocation)
    {
        $id_allocation = (int) $id_allocation;
        $rows = self::syncCartAllocations($cart);
        $target = null;
        foreach ($rows as $row) {
            if ((int) $row['id_hsms_cart_allocation'] === $id_allocation) {
                $target = $row;
                break;
            }
        }

        if (!$target) {
            return ['success' => false, 'error_code' => 'allocation_not_found'];
        }

        $first_sibling = null;
        foreach ($rows as $row) {
            if (
                (int) $row['id_hsms_cart_allocation'] !== $id_allocation
                && (int) $row['id_product'] === (int) $target['id_product']
                && (int) $row['id_product_attribute'] === (int) $target['id_product_attribute']
                && (int) $row['id_customization'] === (int) $target['id_customization']
            ) {
                $first_sibling = $row;
                break;
            }
        }

        if (!$first_sibling) {
            return ['success' => false, 'error_code' => 'cannot_remove_only_address'];
        }

        HsMsAllocation::updateQuantityById(
            (int) $first_sibling['id_hsms_cart_allocation'],
            (int) $first_sibling['quantity'] + (int) $target['quantity']
        );
        HsMsAllocation::deleteById($id_allocation);

        self::afterAllocationChanged($cart);

        return ['success' => true];
    }

    /**
     * Reset cart delivery option cache and synchronize cart primary address after any allocation change.
     *
     * @param Cart $cart
     */
    public static function afterAllocationChanged(Cart $cart)
    {
        self::clearCache((int) $cart->id);
        self::syncPrimaryCartAddress($cart);

        // Invalidate stale delivery options so PS recomputes per-address shipping cleanly
        $cart->delivery_option = '';
        $cart->id_carrier = 0;
        $cart->update();

        Cache::clean('getContextualValue_*');
        $cart->getPackageList(true);
        $cart->getDeliveryOptionList(null, true);
    }

    /**
     * Return Address objects keyed by address ID for a multi-shipping cart.
     *
     * @param Cart $cart
     *
     * @return Address[]
     */
    public static function getAddressCollection(Cart $cart)
    {
        $ids = HsMsAllocation::getDistinctAddressIds((int) $cart->id);
        $collection = [];
        foreach ($ids as $id_address) {
            $address = new Address((int) $id_address);
            if (Validate::isLoadedObject($address) && !$address->deleted) {
                $collection[(int) $id_address] = $address;
            }
        }

        return $collection;
    }

    /**
     * Build a multi-address package list grouped by (id_address_delivery, carrier compatibility).
     * Mirrors PrestaShop's native Cart::getPackageList structure so PaymentModule::validateOrder()
     * splits orders natively with a shared reference.
     *
     * @param Cart $cart
     * @param bool $flush
     *
     * @return array
     */
    public static function buildPackageList(Cart $cart, $flush = false)
    {
        $id_cart = (int) $cart->id;
        if (!$flush && isset(self::$package_list_cache[$id_cart])) {
            return self::$package_list_cache[$id_cart];
        }

        if (!empty(self::$package_list_guard[$id_cart])) {
            return [];
        }
        self::$package_list_guard[$id_cart] = true;

        try {
            $allocations = self::syncCartAllocations($cart);
            $raw_products = $cart->getProducts($flush, false, null, true);

            if (empty($allocations) || empty($raw_products)) {
                return [];
            }

            // Index raw product data by composite item key
            $product_map = [];
            foreach ($raw_products as $product) {
                $key = HsMsAllocation::makeItemKey(
                    (int) $product['id_product'],
                    isset($product['id_product_attribute']) ? (int) $product['id_product_attribute'] : 0,
                    isset($product['id_customization']) ? (int) $product['id_customization'] : 0
                );
                if (!isset($product_map[$key])) {
                    $product_map[$key] = $product;
                }
            }

            // Expand products per allocation row with proportional totals and carrier availability per destination address
            $grouped_by_address = [];

            foreach ($allocations as $alloc) {
                $key = HsMsAllocation::makeItemKey(
                    (int) $alloc['id_product'],
                    (int) $alloc['id_product_attribute'],
                    (int) $alloc['id_customization']
                );
                if (!isset($product_map[$key])) {
                    continue;
                }

                $id_address = (int) $alloc['id_address_delivery'];
                $alloc_qty = (int) $alloc['quantity'];
                if ($alloc_qty <= 0) {
                    continue;
                }

                $base_product = $product_map[$key];
                $item = self::sliceProductLine($base_product, $alloc_qty, $id_address);

                // Compute available carriers for this product specifically at $id_address
                $orig_delivery_addr = (int) $cart->id_address_delivery;
                $cart->id_address_delivery = $id_address;
                try {
                    $item['carrier_list'] = Carrier::getAvailableCarrierList(
                        new Product((int) $item['id_product']),
                        0,
                        $id_address,
                        null,
                        $cart
                    );
                } finally {
                    $cart->id_address_delivery = $orig_delivery_addr;
                }

                if (empty($item['carrier_list'])) {
                    $item['carrier_list'] = [0 => 0];
                }

                if (!isset($grouped_by_address[$id_address])) {
                    $grouped_by_address[$id_address] = [];
                }
                $grouped_by_address[$id_address][] = $item;
            }

            // Inside each address, group products by common carrier to minimize packages
            $final_package_list = [];
            foreach ($grouped_by_address as $id_address => $address_products) {
                $packages = self::groupProductsByCommonCarriers($address_products);
                $final_package_list[(int) $id_address] = $packages;
            }

            self::$package_list_cache[$id_cart] = $final_package_list;

            return $final_package_list;
        } finally {
            unset(self::$package_list_guard[$id_cart]);
        }
    }

    /**
     * Clone a cart product line with an allocated quantity, delivery address, and scaled totals.
     *
     * @param array $base_product
     * @param int $alloc_qty
     * @param int $id_address
     *
     * @return array
     */
    public static function sliceProductLine(array $base_product, $alloc_qty, $id_address)
    {
        $item = $base_product;
        $base_qty = isset($base_product['cart_quantity']) ? (int) $base_product['cart_quantity'] : (int) $base_product['quantity'];
        $alloc_qty = (int) $alloc_qty;
        $ratio = ($base_qty > 0) ? ($alloc_qty / $base_qty) : 1;

        $item['id_address_delivery'] = (int) $id_address;
        $item['cart_quantity'] = $alloc_qty;
        $item['quantity'] = $alloc_qty;

        if (isset($base_product['total'])) {
            $item['total'] = $base_product['total'] * $ratio;
        }
        if (isset($base_product['total_wt'])) {
            $item['total_wt'] = $base_product['total_wt'] * $ratio;
        }
        if (isset($base_product['total_customization'])) {
            $item['total_customization'] = $base_product['total_customization'] * $ratio;
        }
        if (isset($base_product['total_customization_wt'])) {
            $item['total_customization_wt'] = $base_product['total_customization_wt'] * $ratio;
        }
        if (isset($base_product['weight'])) {
            $item['weight'] = $base_product['weight'];
        }

        return $item;
    }

    /**
     * Group products belonging to the same address into minimal carrier-compatible packages.
     *
     * @param array $product_list
     *
     * @return array
     */
    public static function groupProductsByCommonCarriers(array $product_list)
    {
        $grouped_by_carriers = [];
        foreach ($product_list as $product) {
            $carrier_list = $product['carrier_list'];
            asort($carrier_list);
            $package_key = implode(',', $carrier_list);

            if (!isset($grouped_by_carriers[$package_key])) {
                $grouped_by_carriers[$package_key] = [
                    'product_list' => [],
                    'carrier_list' => $carrier_list,
                ];
            }
            $grouped_by_carriers[$package_key]['product_list'][] = $product;
        }

        $carrier_count = [];
        foreach ($grouped_by_carriers as $data) {
            foreach ($data['carrier_list'] as $id_carrier) {
                if (!isset($carrier_count[$id_carrier])) {
                    $carrier_count[$id_carrier] = 0;
                }
                ++$carrier_count[$id_carrier];
            }
        }
        arsort($carrier_count);

        $packages = [];
        foreach ($grouped_by_carriers as $data) {
            foreach ($carrier_count as $id_carrier => $count) {
                if (array_key_exists($id_carrier, $data['carrier_list']) || in_array($id_carrier, $data['carrier_list'], true)) {
                    if (!isset($packages[$id_carrier])) {
                        $packages[$id_carrier] = [
                            'carrier_list' => $data['carrier_list'],
                            'product_list' => [],
                        ];
                    }
                    $packages[$id_carrier]['carrier_list'] = array_intersect(
                        $packages[$id_carrier]['carrier_list'],
                        $data['carrier_list']
                    );
                    $packages[$id_carrier]['product_list'] = array_merge(
                        $packages[$id_carrier]['product_list'],
                        $data['product_list']
                    );
                    break;
                }
            }
        }

        $result = [];
        foreach ($packages as $data) {
            $result[] = [
                'product_list' => $data['product_list'],
                'carrier_list' => $data['carrier_list'],
                'warehouse_list' => [0 => 0],
                'id_warehouse' => 0,
            ];
        }

        return $result;
    }

    /**
     * Extract destination delivery address ID from a package product list.
     *
     * @param Cart $cart
     * @param array|null $product_list
     *
     * @return int
     */
    public static function resolvePackageAddressId(Cart $cart, $product_list)
    {
        if (is_array($product_list) && !empty($product_list)) {
            $first = reset($product_list);
            if (is_array($first) && !empty($first['id_address_delivery'])) {
                return (int) $first['id_address_delivery'];
            }
        }

        return (int) $cart->id_address_delivery;
    }

    /**
     * Build view data for the Checkout Addresses step multi-address matrix.
     *
     * @param Cart $cart
     * @param Context $context
     *
     * @return array
     */
    public static function buildCheckoutAddressViewData(Cart $cart, Context $context)
    {
        $id_customer = (int) $cart->id_customer;
        $id_lang = (int) $context->language->id;
        $enabled = self::isCartEnabled($cart);

        $addresses = [];
        if ($id_customer > 0) {
            $customer = new Customer($id_customer);
            if (Validate::isLoadedObject($customer)) {
                $raw_addresses = $customer->getAddresses($id_lang);
                foreach ($raw_addresses as $addr) {
                    if (!empty($addr['deleted'])) {
                        continue;
                    }
                    $addresses[] = [
                        'id_address' => (int) $addr['id_address'],
                        'alias' => $addr['alias'],
                        'firstname' => $addr['firstname'],
                        'lastname' => $addr['lastname'],
                        'address1' => $addr['address1'],
                        'postcode' => $addr['postcode'],
                        'city' => $addr['city'],
                        'country' => $addr['country'],
                        'label' => $addr['alias'] . ' - ' . $addr['address1'] . ', ' . $addr['city'],
                    ];
                }
            }
        }

        $items = [];
        $allocations = ($id_customer > 0) ? self::syncCartAllocations($cart) : [];
        $products = $cart->getProducts(false, false, null, true);

        $product_map = [];
        foreach ($products as $product) {
            $key = HsMsAllocation::makeItemKey(
                (int) $product['id_product'],
                isset($product['id_product_attribute']) ? (int) $product['id_product_attribute'] : 0,
                isset($product['id_customization']) ? (int) $product['id_customization'] : 0
            );
            $product_map[$key] = $product;
        }

        $allocs_by_key = [];
        foreach ($allocations as $row) {
            $key = HsMsAllocation::makeItemKey(
                (int) $row['id_product'],
                (int) $row['id_product_attribute'],
                (int) $row['id_customization']
            );
            if (!isset($allocs_by_key[$key])) {
                $allocs_by_key[$key] = [];
            }
            $allocs_by_key[$key][] = $row;
        }

        $link = $context->link;
        $address_count = count($addresses);

        foreach ($product_map as $key => $product) {
            $image_url = '';
            if (!empty($product['id_image'])) {
                $image_type = method_exists('ImageType', 'getFormattedName')
                    ? ImageType::getFormattedName('small')
                    : 'small_default';
                $image_url = $link->getImageLink($product['link_rewrite'], $product['id_image'], $image_type);
                if (
                    $image_url
                    && strpos($image_url, 'http://') !== 0
                    && strpos($image_url, 'https://') !== 0
                    && strpos($image_url, '//') !== 0
                    && strpos($image_url, '/') !== 0
                ) {
                    $image_url = Tools::getShopProtocol() . $image_url;
                }
            }

            $line_allocs = isset($allocs_by_key[$key]) ? $allocs_by_key[$key] : [];
            $is_split = count($line_allocs) > 1;
            $used_address_ids = [];
            foreach ($line_allocs as $row) {
                $used_address_ids[] = (int) $row['id_address_delivery'];
            }
            $has_unused_address = count($used_address_ids) < $address_count;

            $formatted_allocs = [];
            foreach ($line_allocs as $row) {
                $row_qty = (int) $row['quantity'];
                $formatted_allocs[] = [
                    'id_allocation' => (int) $row['id_hsms_cart_allocation'],
                    'id_address_delivery' => (int) $row['id_address_delivery'],
                    'quantity' => $row_qty,
                    'can_split' => Configuration::get('HSMS_SHOW_SPLIT_BUTTON') && $row_qty >= 2 && $has_unused_address,
                    'can_duplicate' => Configuration::get('HSMS_SHOW_SPLIT_BUTTON') && $has_unused_address,
                    'can_remove' => $is_split,
                ];
            }

            $items[] = [
                'key' => $key,
                'id_product' => (int) $product['id_product'],
                'id_product_attribute' => (int) $product['id_product_attribute'],
                'id_customization' => (int) $product['id_customization'],
                'name' => $product['name'],
                'attributes' => isset($product['attributes_small']) ? $product['attributes_small'] : '',
                'reference' => isset($product['reference']) ? $product['reference'] : '',
                'is_virtual' => !empty($product['is_virtual']),
                'total_qty' => isset($product['cart_quantity']) ? (int) $product['cart_quantity'] : (int) $product['quantity'],
                'image_url' => $image_url,
                'product_url' => $link->getProductLink((int) $product['id_product'], $product['link_rewrite']),
                'allocations' => $formatted_allocs,
                'is_split' => $is_split,
            ];
        }

        $new_address_url = $link->getPageLink('order', true, null, ['newAddress' => 'delivery']);

        return [
            'enabled' => $enabled,
            'is_logged' => ($id_customer > 0),
            'addresses' => $addresses,
            'address_count' => $address_count,
            'items' => $items,
            'distinct_address_count' => HsMsAllocation::countDistinctAddresses((int) $cart->id),
            'allow_split' => (bool) Configuration::get('HSMS_SHOW_SPLIT_BUTTON'),
            'new_address_url' => $new_address_url,
        ];
    }

    /**
     * Build view data for the Checkout Shipping step grouped by destination address.
     *
     * @param Cart $cart
     * @param Context $context
     *
     * @return array
     */
    public static function buildCheckoutShippingViewData(Cart $cart, Context $context)
    {
        $id_lang = (int) $context->language->id;
        $package_list = $cart->getPackageList(true);
        $delivery_option_list = $cart->getDeliveryOptionList(null, true);
        $selected_options = $cart->getDeliveryOption(null, false, false);
        if (!is_array($selected_options)) {
            $selected_options = [];
        }

        $include_taxes = !Product::getTaxCalculationMethod((int) $cart->id_customer) && (int) Configuration::get('PS_TAX');
        $display_tax_label = (bool) Configuration::get('PS_TAX');
        $notes_by_address = HsMsAllocation::getNotesByCart((int) $cart->id);
        $has_missing_carrier = false;
        $groups = [];

        foreach ($package_list as $id_address => $packages) {
            $id_address = (int) $id_address;
            $address = new Address($id_address, $id_lang);
            if (!Validate::isLoadedObject($address)) {
                continue;
            }

            $country_name = Country::getNameById($id_lang, (int) $address->id_country);
            $products_summary = [];
            foreach ($packages as $package) {
                foreach ($package['product_list'] as $product) {
                    $products_summary[] = [
                        'name' => $product['name'],
                        'attributes' => isset($product['attributes_small']) ? $product['attributes_small'] : '',
                        'quantity' => isset($product['cart_quantity']) ? (int) $product['cart_quantity'] : (int) $product['quantity'],
                    ];
                }
            }

            $options = [];
            $selected_key = isset($selected_options[$id_address]) ? $selected_options[$id_address] : '';

            if (!empty($delivery_option_list[$id_address])) {
                foreach ($delivery_option_list[$id_address] as $option_key => $option_data) {
                    $carrier_names = [];
                    $carrier_delays = [];
                    $logo_url = '';

                    foreach ($option_data['carrier_list'] as $id_carrier => $carrier_entry) {
                        $carrier_instance = $carrier_entry['instance'];
                        $carrier_names[] = $carrier_instance->name;
                        if (isset($carrier_instance->delay[$id_lang])) {
                            $carrier_delays[] = $carrier_instance->delay[$id_lang];
                        }
                        if ($logo_url === '' && !empty($carrier_entry['logo'])) {
                            $logo_url = $carrier_entry['logo'];
                        }
                    }

                    $price_value = $include_taxes
                        ? (float) $option_data['total_price_with_tax']
                        : (float) $option_data['total_price_without_tax'];

                    if (!empty($option_data['is_free']) || $price_value <= 0) {
                        $price_formatted = '';
                        $is_free = true;
                    } else {
                        $is_free = false;
                        $price_formatted = self::formatPrice($price_value, $context);
                    }

                    $options[] = [
                        'key' => $option_key,
                        'name' => implode(' + ', $carrier_names),
                        'delay' => implode(' / ', array_unique($carrier_delays)),
                        'logo' => $logo_url,
                        'is_free' => $is_free,
                        'price' => $price_formatted,
                        'price_raw' => $price_value,
                        'selected' => ($selected_key === $option_key),
                    ];
                }
            }

            if (empty($options)) {
                $has_missing_carrier = true;
            }

            $groups[] = [
                'id_address' => $id_address,
                'alias' => $address->alias,
                'recipient' => trim($address->firstname . ' ' . $address->lastname),
                'address_line' => trim($address->address1 . ($address->address2 ? ', ' . $address->address2 : '')),
                'city_line' => trim($address->postcode . ' ' . $address->city . ', ' . $country_name),
                'products' => $products_summary,
                'options' => $options,
                'selected_key' => $selected_key,
                'has_carriers' => !empty($options),
                'note' => isset($notes_by_address[$id_address]) ? $notes_by_address[$id_address] : '',
            ];
        }

        return [
            'groups' => $groups,
            'include_taxes' => $include_taxes,
            'display_tax_label' => $display_tax_label,
            'has_missing_carrier' => $has_missing_carrier,
        ];
    }

    /**
     * Fetch formatted sibling orders sharing the same Order reference.
     *
     * @param string $reference
     * @param int $id_lang
     * @param Context $context
     * @param int|null $exclude_order_id
     *
     * @return array
     */
    public static function getSiblingOrdersByReference($reference, $id_lang, Context $context, $exclude_order_id = null)
    {
        $reference = (string) $reference;
        if ($reference === '') {
            return [];
        }

        $orders = Order::getByReference($reference);
        $list = [];
        foreach ($orders as $order) {
            if (!$order instanceof Order || !Validate::isLoadedObject($order)) {
                continue;
            }
            $id_order = (int) $order->id;
            $address = new Address((int) $order->id_address_delivery, (int) $id_lang);
            $carrier = new Carrier((int) $order->id_carrier, (int) $id_lang);
            $state = new OrderState((int) $order->current_state, (int) $id_lang);

            $product_details = $order->getProductsDetail();
            $items = [];
            if (is_array($product_details)) {
                foreach ($product_details as $detail) {
                    $items[] = [
                        'name' => $detail['product_name'],
                        'quantity' => (int) $detail['product_quantity'],
                    ];
                }
            }

            $note = self::getOrderCustomerNote($id_order);

            $list[] = [
                'id_order' => $id_order,
                'is_current' => ($exclude_order_id !== null && (int) $exclude_order_id === $id_order),
                'reference' => $order->reference,
                'address_alias' => Validate::isLoadedObject($address) ? $address->alias : '',
                'address_summary' => Validate::isLoadedObject($address)
                    ? trim($address->firstname . ' ' . $address->lastname . ', ' . $address->address1 . ', ' . $address->postcode . ' ' . $address->city)
                    : '',
                'carrier_name' => Validate::isLoadedObject($carrier) ? $carrier->name : '-',
                'state_name' => Validate::isLoadedObject($state) ? $state->name : '',
                'state_color' => Validate::isLoadedObject($state) ? $state->color : '#777777',
                'total_shipping' => self::formatPrice((float) $order->total_shipping_tax_incl, $context, (int) $order->id_currency),
                'total_paid' => self::formatPrice((float) $order->total_paid_tax_incl, $context, (int) $order->id_currency),
                'items' => $items,
                'note' => $note,
                'fo_url' => $context->link->getPageLink('order-detail', true, null, ['id_order' => $id_order]),
            ];
        }

        return $list;
    }

    /**
     * Save per-address order notes submitted as an array [id_address => note].
     *
     * @param Cart $cart
     * @param array $notes
     */
    public static function saveSubmittedNotes(Cart $cart, array $notes)
    {
        if ((int) $cart->id <= 0 || empty($notes)) {
            return;
        }

        $valid_addresses = HsMsAllocation::getDistinctAddressIds((int) $cart->id);
        foreach ($notes as $addr_id => $note_text) {
            $addr_id = (int) $addr_id;
            if ($addr_id > 0 && in_array($addr_id, $valid_addresses, true) && is_string($note_text)) {
                HsMsAllocation::saveNote((int) $cart->id, $addr_id, $note_text);
            }
        }
    }

    /**
     * Attach the saved per-address note for a newly created sub-order as a native PrestaShop
     * order Message + CustomerThread/CustomerMessage so it appears in both FO and BO order pages.
     *
     * @param Order $order
     * @param Context $context
     */
    public static function attachOrderNoteForSubOrder(Order $order, Context $context)
    {
        if (!Validate::isLoadedObject($order) || (int) $order->id_cart <= 0 || (int) $order->id_address_delivery <= 0) {
            return;
        }

        $note = trim(HsMsAllocation::getNote((int) $order->id_cart, (int) $order->id_address_delivery));
        if ($note === '') {
            return;
        }

        // Avoid duplicate insertion if the exact same message already exists for this order.
        $query = new DbQuery();
        $query->select('`id_message`');
        $query->from('message');
        $query->where('`id_order` = ' . (int) $order->id . ' AND `message` = \'' . pSQL($note) . '\' AND `private` = 0');
        $existing = Db::getInstance()->getValue($query);
        if ($existing) {
            return;
        }

        $message = new Message();
        $message->message = $note;
        // Set id_cart = 0 so PaymentModule::validateOrder()'s Message::getMessageByCartId()
        // loop cannot reassign this sub-order's note to the next sub-order in the same checkout.
        $message->id_cart = 0;
        $message->id_customer = (int) $order->id_customer;
        $message->id_order = (int) $order->id;
        $message->private = false;
        if (!$message->add()) {
            return;
        }

        $customer = new Customer((int) $order->id_customer);
        if (!Validate::isLoadedObject($customer)) {
            return;
        }

        $customer_thread = new CustomerThread();
        $customer_thread->id_contact = 0;
        $customer_thread->id_customer = (int) $order->id_customer;
        $customer_thread->id_shop = (int) $order->id_shop;
        $customer_thread->id_order = (int) $order->id;
        $customer_thread->id_lang = (int) $order->id_lang;
        $customer_thread->email = $customer->email;
        $customer_thread->status = 'open';
        $customer_thread->token = Tools::passwdGen(12);
        if ($customer_thread->add()) {
            $customer_message = new CustomerMessage();
            $customer_message->id_customer_thread = (int) $customer_thread->id;
            $customer_message->id_employee = 0;
            $customer_message->message = $note;
            $customer_message->private = false;
            $customer_message->add();
        }
    }

    /**
     * Fetch the latest public customer note attached to an order.
     *
     * @param int $id_order
     *
     * @return string
     */
    public static function getOrderCustomerNote($id_order)
    {
        $id_order = (int) $id_order;
        if ($id_order <= 0) {
            return '';
        }

        $query = new DbQuery();
        $query->select('`message`');
        $query->from('message');
        $query->where('`id_order` = ' . $id_order . ' AND `private` = 0');
        $query->orderBy('`id_message` DESC');
        $value = Db::getInstance()->getValue($query);

        return ($value !== false && $value !== null) ? (string) $value : '';
    }

    /**
     * Format a currency amount safely across PS 1.7, 8, and 9.
     *
     * @param float $amount
     * @param Context $context
     * @param int|null $id_currency
     *
     * @return string
     */
    public static function formatPrice($amount, Context $context, $id_currency = null)
    {
        $currency = ($id_currency !== null) ? new Currency((int) $id_currency) : $context->currency;

        if (isset($context->currentLocale) && method_exists($context->currentLocale, 'formatPrice')) {
            return $context->currentLocale->formatPrice((float) $amount, $currency->iso_code);
        }

        if (is_callable(['Tools', 'displayPrice'])) {
            return (string) call_user_func(['Tools', 'displayPrice'], (float) $amount, $currency);
        }

        return number_format((float) $amount, 2) . ' ' . $currency->iso_code;
    }
}
