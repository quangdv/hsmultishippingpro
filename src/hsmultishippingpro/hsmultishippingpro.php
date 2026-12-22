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

require_once __DIR__ . '/classes/HsMsAllocation.php';
require_once __DIR__ . '/classes/HsMsCartService.php';

class HsMultiShippingPro extends Module
{
    public const CONFIG_ENABLED = 'HSMS_ENABLED';
    public const CONFIG_DEFAULT_CHECKED = 'HSMS_DEFAULT_CHECKED';
    public const CONFIG_SHOW_ON_CART = 'HSMS_SHOW_ON_CART';
    public const CONFIG_SHOW_ON_CHECKOUT = 'HSMS_SHOW_ON_CHECKOUT';
    public const CONFIG_SHOW_SPLIT_BUTTON = 'HSMS_SHOW_SPLIT_BUTTON';
    public const CLASS_ADMIN_TAB = 'AdminHsMultiShippingPro';
    public const CLASS_PARENT_TAB = 'AdminParentShipping';

    /**
     * Centralized translatable texts available to controllers, hooks, and JS.
     *
     * @var array
     */
    public $i18n = [];

    public function __construct()
    {
        $this->name = 'hsmultishippingpro';
        $this->tab = 'shipping_logistics';
        $this->version = '1.0.0';
        $this->author = 'PrestaMonster';
        $this->need_instance = 0;
        $this->bootstrap = true;
        $this->ps_versions_compliancy = [
            'min' => '1.7.0.0',
            'max' => _PS_VERSION_,
        ];
        $this->module_key = '1d3fea109436003808f22651a6d8b715';
        $this->author_address = '0x741A23f5969c86d9118808f1eAC29D40B37562F1';
        $this->author = 'PrestaMonster';

        parent::__construct();
        $this->initTranslations();

        $this->displayName = $this->l('Multi Shipping Pro');
        $this->description = $this->l('Allow customers to ship products and split quantities to multiple delivery addresses with per-address carriers on PrestaShop 1.7, 8, and 9.');
        $this->confirmUninstall = $this->l('Are you sure you want to uninstall Multi Shipping Pro? Saved cart address assignments will be removed.');
    }

    /**
     * Initialize all translatable module texts in one place for controllers, hooks, and JavaScript.
     */
    protected function initTranslations()
    {
        $source = basename(__FILE__, '.php');
        $this->i18n = [
            'module_display_name' => $this->l('Multi Shipping Pro', $source),
            'settings_updated' => $this->l('Multi Shipping Pro settings have been updated.', $source),
            'settings_title' => $this->l('Multi-Address Shipping Settings', $source),
            'enable_multi_shipping' => $this->l('Enable Multi Shipping', $source),
            'enable_multi_shipping_desc' => $this->l('Turn multi-address shipping on or off across the storefront.', $source),
            'enable_default_checked' => $this->l('Enable by default for new carts', $source),
            'enable_default_checked_desc' => $this->l('When enabled, the multi-address option starts checked until the customer turns it off for their cart.', $source),
            'show_on_cart' => $this->l('Show toggle on Shopping Cart page', $source),
            'show_on_cart_desc' => $this->l('Display the multi-address delivery checkbox in the shopping cart footer.', $source),
            'show_on_checkout' => $this->l('Show address assignment in Checkout', $source),
            'show_on_checkout_desc' => $this->l('Display the per-product delivery address assignment panel during the Checkout Addresses step.', $source),
            'allow_split_quantity' => $this->l('Allow splitting product quantities', $source),
            'allow_split_quantity_desc' => $this->l('Allow customers with quantity 2 or more to ship units of the same product to different addresses.', $source),
            'yes' => $this->l('Yes', $source),
            'no' => $this->l('No', $source),
            'save' => $this->l('Save', $source),
            'error_generic' => $this->l('Could not update multi-address delivery settings. Please try again.', $source),
            'confirm_remove_split' => $this->l('Remove this delivery address and return its units to the first address?', $source),
            'module_not_loaded' => $this->l('Module Multi Shipping Pro is not loaded.', $source),
            'module_disabled' => $this->l('Multi Shipping Pro is disabled.', $source),
            'invalid_security_token' => $this->l('Invalid security token.', $source),
            'cart_not_found' => $this->l('Cart not found.', $source),
            'sign_in_required' => $this->l('Please sign in to manage multiple delivery addresses.', $source),
            'no_shipping_option_selected' => $this->l('No shipping option selected.', $source),
            'unknown_action' => $this->l('Unknown action.', $source),
            'invalid_delivery_address' => $this->l('Invalid delivery address.', $source),
            'allocation_not_found' => $this->l('Allocation line not found.', $source),
            'quantity_splitting_disabled' => $this->l('Quantity splitting is disabled.', $source),
            'add_second_address_before_split' => $this->l('Please add a second delivery address before splitting quantities.', $source),
            'min_quantity_to_split' => $this->l('Quantity must be at least 2 to split across addresses.', $source),
            'all_addresses_assigned_split' => $this->l('All saved addresses are already assigned to this product. Add a new address first.', $source),
            'multi_address_splitting_disabled' => $this->l('Multi-address splitting is disabled.', $source),
            'add_second_address_first' => $this->l('Please add a second delivery address first.', $source),
            'all_addresses_assigned_duplicate' => $this->l('All saved addresses are already assigned to this product. Create a new address first.', $source),
            'not_enough_stock_additional' => $this->l('Not enough stock available to ship an additional unit to another address.', $source),
            'quantity_min_one' => $this->l('Quantity must be at least 1.', $source),
            'could_not_decrease_quantity' => $this->l('Could not decrease product quantity.', $source),
            'requested_quantity_out_of_stock' => $this->l('Requested quantity is not available in stock.', $source),
            'quantity_exceeds_available' => $this->l('Quantity exceeds available units for this product.', $source),
            'cannot_remove_only_address' => $this->l('Cannot remove the only delivery address for this product.', $source),
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function install()
    {
        if (!$this->installDb()) {
            return false;
        }

        return parent::install()
            && $this->installConfigs()
            && $this->registerHooks()
            && $this->installTab();
    }

    /**
     * {@inheritdoc}
     */
    public function uninstall()
    {
        $this->uninstallTab();
        $this->uninstallConfigs();
        $this->uninstallDb();

        return parent::uninstall();
    }

    /**
     * Fetch all tab IDs matching our admin controller class directly from DB (bypassing cache).
     *
     * @return int[]
     */
    protected function getAdminTabIds()
    {
        $query = new DbQuery();
        $query->select('`id_tab`');
        $query->from('tab');
        $query->where('`class_name` = \'' . pSQL(self::CLASS_ADMIN_TAB) . '\'');
        $query->orderBy('`id_tab` ASC');
        $rows = Db::getInstance()->executeS($query, true, false);
        if (!is_array($rows)) {
            return [];
        }

        $ids = [];
        foreach ($rows as $row) {
            $id = (int) $row['id_tab'];
            if ($id > 0) {
                $ids[] = $id;
            }
        }

        return $ids;
    }

    /**
     * Install Back Office menu tab under Shipping (deduplicating any existing rows).
     *
     * @return bool
     */
    public function installTab()
    {
        $existing_ids = $this->getAdminTabIds();
        $id_tab = !empty($existing_ids) ? (int) array_shift($existing_ids) : 0;

        // Remove any duplicate tab rows that trigger Doctrine NonUniqueResultException in PS 9.
        foreach ($existing_ids as $duplicate_id) {
            $dup_tab = new Tab((int) $duplicate_id);
            if (Validate::isLoadedObject($dup_tab)) {
                $dup_tab->delete();
            }
        }

        $tab = $id_tab > 0 ? new Tab($id_tab) : new Tab();
        $tab->class_name = self::CLASS_ADMIN_TAB;
        $tab->module = $this->name;
        $tab->id_parent = (int) Tab::getIdFromClassName(self::CLASS_PARENT_TAB);
        $tab->active = true;
        if (property_exists($tab, 'icon')) {
            $tab->icon = 'local_shipping';
        }

        $languages = Language::getLanguages(false);
        foreach ($languages as $lang) {
            $tab->name[(int) $lang['id_lang']] = 'Multi Shipping Pro';
        }

        return $id_tab > 0 ? (bool) $tab->update() : (bool) $tab->add();
    }

    /**
     * Remove all Back Office menu tab rows matching this module controller.
     *
     * @return bool
     */
    public function uninstallTab()
    {
        $tab_ids = $this->getAdminTabIds();
        if (empty($tab_ids)) {
            return true;
        }

        $ok = true;
        foreach ($tab_ids as $id_tab) {
            $tab = new Tab((int) $id_tab);
            if (Validate::isLoadedObject($tab) && !$tab->delete()) {
                $ok = false;
            }
        }

        return $ok;
    }

    /**
     * Create module tables.
     *
     * @return bool
     */
    protected function installDb()
    {
        return (bool) require __DIR__ . '/sql/install.php';
    }

    /**
     * Drop module tables.
     *
     * @return bool
     */
    protected function uninstallDb()
    {
        return (bool) require __DIR__ . '/sql/uninstall.php';
    }

    /**
     * Seed default configuration keys.
     *
     * @return bool
     */
    protected function installConfigs()
    {
        $defaults = [
            self::CONFIG_ENABLED => 1,
            self::CONFIG_DEFAULT_CHECKED => 0,
            self::CONFIG_SHOW_ON_CART => 1,
            self::CONFIG_SHOW_ON_CHECKOUT => 1,
            self::CONFIG_SHOW_SPLIT_BUTTON => 1,
        ];

        foreach ($defaults as $key => $value) {
            if (!Configuration::updateValue($key, (int) $value)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Remove configuration keys.
     */
    protected function uninstallConfigs()
    {
        $keys = [
            self::CONFIG_ENABLED,
            self::CONFIG_DEFAULT_CHECKED,
            self::CONFIG_SHOW_ON_CART,
            self::CONFIG_SHOW_ON_CHECKOUT,
            self::CONFIG_SHOW_SPLIT_BUTTON,
        ];

        foreach ($keys as $key) {
            Configuration::deleteByName($key);
        }
    }

    /**
     * Register all required Front Office and Back Office hooks.
     *
     * @return bool
     */
    protected function registerHooks()
    {
        $hooks = [
            'actionFrontControllerSetMedia',
            'actionAdminControllerSetMedia',
            'actionCartSave',
            'actionDuplicateCartData',
            'actionCarrierProcess',
            'actionValidateOrder',
            'displayShoppingCartFooter',
            'displayAddressSelectorBottom',
            'displayBeforeCarrier',
            'displayOrderConfirmation',
            'displayOrderDetail',
            'displayAdminOrderMainBottom',
            'displayAdminOrder',
        ];

        foreach ($hooks as $hook) {
            if (!$this->registerHook($hook)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Back Office configuration page.
     *
     * @return string
     */
    public function getContent()
    {
        $output = '';

        if (Tools::isSubmit('submitHsMsConfig')) {
            $output .= $this->processConfigForm();
        }

        $this->context->smarty->assign([
            'hsms_module_version' => $this->version,
            'hsms_ps_version' => _PS_VERSION_,
            'hsms_override_ok' => $this->isCartOverrideInstalled(),
            'hsms_overrides_disabled' => (bool) Configuration::get('PS_DISABLE_OVERRIDES'),
        ]);

        $output .= $this->display(__FILE__, 'views/templates/admin/configure_header.tpl');
        $output .= $this->renderConfigForm();

        return $output;
    }

    /**
     * Save configuration values submitted from Back Office.
     *
     * @return string
     */
    protected function processConfigForm()
    {
        Configuration::updateValue(self::CONFIG_ENABLED, (int) Tools::getValue(self::CONFIG_ENABLED));
        Configuration::updateValue(self::CONFIG_DEFAULT_CHECKED, (int) Tools::getValue(self::CONFIG_DEFAULT_CHECKED));
        Configuration::updateValue(self::CONFIG_SHOW_ON_CART, (int) Tools::getValue(self::CONFIG_SHOW_ON_CART));
        Configuration::updateValue(self::CONFIG_SHOW_ON_CHECKOUT, (int) Tools::getValue(self::CONFIG_SHOW_ON_CHECKOUT));
        Configuration::updateValue(self::CONFIG_SHOW_SPLIT_BUTTON, (int) Tools::getValue(self::CONFIG_SHOW_SPLIT_BUTTON));

        return $this->displayConfirmation($this->i18n['settings_updated']);
    }

    /**
     * Render PrestaShop HelperForm for module settings.
     *
     * @return string
     */
    protected function renderConfigForm()
    {
        $fields_form = [
            'form' => [
                'legend' => [
                    'title' => $this->i18n['settings_title'],
                    'icon' => 'icon-truck',
                ],
                'input' => [
                    [
                        'type' => 'switch',
                        'label' => $this->i18n['enable_multi_shipping'],
                        'name' => self::CONFIG_ENABLED,
                        'is_bool' => true,
                        'desc' => $this->i18n['enable_multi_shipping_desc'],
                        'values' => [
                            ['id' => 'hsms_enabled_on', 'value' => 1, 'label' => $this->i18n['yes']],
                            ['id' => 'hsms_enabled_off', 'value' => 0, 'label' => $this->i18n['no']],
                        ],
                    ],
                    [
                        'type' => 'switch',
                        'label' => $this->i18n['enable_default_checked'],
                        'name' => self::CONFIG_DEFAULT_CHECKED,
                        'is_bool' => true,
                        'desc' => $this->i18n['enable_default_checked_desc'],
                        'values' => [
                            ['id' => 'hsms_default_on', 'value' => 1, 'label' => $this->i18n['yes']],
                            ['id' => 'hsms_default_off', 'value' => 0, 'label' => $this->i18n['no']],
                        ],
                    ],
                    [
                        'type' => 'switch',
                        'label' => $this->i18n['show_on_cart'],
                        'name' => self::CONFIG_SHOW_ON_CART,
                        'is_bool' => true,
                        'desc' => $this->i18n['show_on_cart_desc'],
                        'values' => [
                            ['id' => 'hsms_cart_on', 'value' => 1, 'label' => $this->i18n['yes']],
                            ['id' => 'hsms_cart_off', 'value' => 0, 'label' => $this->i18n['no']],
                        ],
                    ],
                    [
                        'type' => 'switch',
                        'label' => $this->i18n['show_on_checkout'],
                        'name' => self::CONFIG_SHOW_ON_CHECKOUT,
                        'is_bool' => true,
                        'desc' => $this->i18n['show_on_checkout_desc'],
                        'values' => [
                            ['id' => 'hsms_checkout_on', 'value' => 1, 'label' => $this->i18n['yes']],
                            ['id' => 'hsms_checkout_off', 'value' => 0, 'label' => $this->i18n['no']],
                        ],
                    ],
                    [
                        'type' => 'switch',
                        'label' => $this->i18n['allow_split_quantity'],
                        'name' => self::CONFIG_SHOW_SPLIT_BUTTON,
                        'is_bool' => true,
                        'desc' => $this->i18n['allow_split_quantity_desc'],
                        'values' => [
                            ['id' => 'hsms_split_on', 'value' => 1, 'label' => $this->i18n['yes']],
                            ['id' => 'hsms_split_off', 'value' => 0, 'label' => $this->i18n['no']],
                        ],
                    ],
                ],
                'submit' => [
                    'title' => $this->i18n['save'],
                ],
            ],
        ];

        $helper = new HelperForm();
        $helper->show_toolbar = false;
        $helper->table = $this->table;
        $helper->module = $this;
        $helper->default_form_language = (int) $this->context->language->id;
        $helper->allow_employee_form_lang = (int) Configuration::get('PS_BO_ALLOW_EMPLOYEE_FORM_LANG');
        $helper->identifier = $this->identifier;
        $helper->submit_action = 'submitHsMsConfig';
        $is_admin_tab = ($this->context->controller instanceof AdminHsMultiShippingProController)
            || (isset($this->context->controller->controller_name) && $this->context->controller->controller_name === self::CLASS_ADMIN_TAB);
        if ($is_admin_tab) {
            $helper->currentIndex = $this->context->link->getAdminLink(self::CLASS_ADMIN_TAB, false);
            $helper->token = Tools::getAdminTokenLite(self::CLASS_ADMIN_TAB);
        } else {
            $helper->currentIndex = $this->context->link->getAdminLink('AdminModules', false)
                . '&configure=' . $this->name
                . '&tab_module=' . $this->tab
                . '&module_name=' . $this->name;
            $helper->token = Tools::getAdminTokenLite('AdminModules');
        }
        $helper->tpl_vars = [
            'fields_value' => [
                self::CONFIG_ENABLED => (int) Configuration::get(self::CONFIG_ENABLED),
                self::CONFIG_DEFAULT_CHECKED => (int) Configuration::get(self::CONFIG_DEFAULT_CHECKED),
                self::CONFIG_SHOW_ON_CART => (int) Configuration::get(self::CONFIG_SHOW_ON_CART),
                self::CONFIG_SHOW_ON_CHECKOUT => (int) Configuration::get(self::CONFIG_SHOW_ON_CHECKOUT),
                self::CONFIG_SHOW_SPLIT_BUTTON => (int) Configuration::get(self::CONFIG_SHOW_SPLIT_BUTTON),
            ],
        ];

        return $helper->generateForm([$fields_form]);
    }

    /**
     * Check whether our Cart override method is active in the shop override path.
     *
     * @return bool
     */
    protected function isCartOverrideInstalled()
    {
        if (!class_exists('Cart')) {
            return false;
        }

        return method_exists('Cart', 'isHsMultiShippingActive');
    }

    /**
     * Load Back Office styles only on module configuration and order detail pages.
     */
    public function hookActionAdminControllerSetMedia()
    {
        $controller = $this->context->controller;
        $controller_name = isset($controller->controller_name) ? (string) $controller->controller_name : '';
        $configure = (string) Tools::getValue('configure', '');

        if (
            $controller_name === 'AdminOrders'
            || $controller_name === self::CLASS_ADMIN_TAB
            || ($controller_name === 'AdminModules' && $configure === $this->name)
        ) {
            $this->context->controller->addCSS($this->_path . 'views/css/admin.css');
        }
    }

    /**
     * Load JS/CSS assets only on Cart, Checkout, Order Confirmation, and Order Detail pages.
     */
    public function hookActionFrontControllerSetMedia()
    {
        if (!HsMsCartService::isGlobalEnabled()) {
            return;
        }

        $controller = $this->context->controller;
        $php_self = isset($controller->php_self) ? (string) $controller->php_self : '';
        $allowed = ['cart', 'order', 'order-confirmation', 'order-detail'];

        if (!in_array($php_self, $allowed, true)) {
            return;
        }

        $this->context->controller->registerStylesheet(
            'hsmultishippingpro-front-css',
            'modules/' . $this->name . '/views/css/front.css',
            ['media' => 'all', 'priority' => 150]
        );

        if (in_array($php_self, ['cart', 'order'], true)) {
            $this->context->controller->registerJavascript(
                'hsmultishippingpro-front-js',
                'modules/' . $this->name . '/views/js/front.js',
                ['position' => 'bottom', 'priority' => 150]
            );

            Media::addJsDef([
                'hsMsConfig' => [
                    'ajaxUrl' => $this->context->link->getModuleLink($this->name, 'ajax', [], true),
                    'token' => Tools::getToken(false),
                    'controller' => $php_self,
                    'enabled' => HsMsCartService::isCartEnabled($this->context->cart),
                    'multiShippingActive' => HsMsCartService::isCartMultiShipping($this->context->cart),
                    'i18n' => [
                        'errorGeneric' => $this->i18n['error_generic'],
                        'confirmRemoveSplit' => $this->i18n['confirm_remove_split'],
                    ],
                ],
            ]);
        }
    }

    /**
     * Keep allocations synchronized whenever PrestaShop saves the cart.
     *
     * @param array $params
     */
    public function hookActionCartSave(array $params)
    {
        if (!HsMsCartService::isGlobalEnabled()) {
            return;
        }

        $cart = isset($params['cart']) ? $params['cart'] : $this->context->cart;
        if (!($cart instanceof Cart) || (int) $cart->id <= 0 || (int) $cart->id_customer <= 0) {
            return;
        }

        if (HsMsCartService::isCartEnabled($cart)) {
            HsMsCartService::syncCartAllocations($cart);
        }
    }

    /**
     * Save per-address order notes when customer submits the Shipping Method step.
     *
     * @param array $params
     */
    public function hookActionCarrierProcess(array $params)
    {
        $cart = isset($params['cart']) ? $params['cart'] : $this->context->cart;
        if (!($cart instanceof Cart) || !HsMsCartService::isCartMultiShipping($cart)) {
            return;
        }

        $notes = Tools::getValue('hsms_delivery_message', []);
        if (is_array($notes) && !empty($notes)) {
            HsMsCartService::saveSubmittedNotes($cart, $notes);
        }
    }

    /**
     * Attach each address-specific order note to its corresponding created sub-order.
     *
     * @param array $params
     */
    public function hookActionValidateOrder(array $params)
    {
        $order = isset($params['order']) ? $params['order'] : null;
        if (!($order instanceof Order) || !Validate::isLoadedObject($order)) {
            return;
        }

        HsMsCartService::attachOrderNoteForSubOrder($order, $this->context);
    }

    /**
     * Duplicate allocations and multi-shipping toggle when a cart is duplicated.
     *
     * @param array $params
     */
    public function hookActionDuplicateCartData(array $params)
    {
        $old_cart_id = isset($params['oldCardId']) ? (int) $params['oldCardId'] : 0;
        if ($old_cart_id <= 0 && isset($params['oldCartId'])) {
            $old_cart_id = (int) $params['oldCartId'];
        }
        $new_cart_id = isset($params['newCartId']) ? (int) $params['newCartId'] : 0;

        if ($old_cart_id > 0 && $new_cart_id > 0) {
            HsMsAllocation::duplicateCart($old_cart_id, $new_cart_id);
        }
    }

    /**
     * Render multi-address toggle checkbox in the Shopping Cart footer.
     *
     * @return string
     */
    public function hookDisplayShoppingCartFooter()
    {
        if (!HsMsCartService::isGlobalEnabled() || !Configuration::get(self::CONFIG_SHOW_ON_CART)) {
            return '';
        }

        $cart = $this->context->cart;
        if (!($cart instanceof Cart) || $cart->nbProducts() <= 0 || $cart->isVirtualCart()) {
            return '';
        }

        $enabled = HsMsCartService::isCartEnabled($cart);
        $distinct_addresses = ((int) $cart->id_customer > 0) ? HsMsAllocation::countDistinctAddresses((int) $cart->id) : 0;

        $this->context->smarty->assign([
            'hsms_enabled' => $enabled,
            'hsms_distinct_addresses' => $distinct_addresses,
            'hsms_is_logged' => ((int) $cart->id_customer > 0),
        ]);

        return $this->display(__FILE__, 'views/templates/hook/display_shopping_cart_footer.tpl');
    }

    /**
     * Render the multi-address product assignment matrix in Checkout Step 2 (Addresses).
     *
     * @return string
     */
    public function hookDisplayAddressSelectorBottom()
    {
        if (!HsMsCartService::isGlobalEnabled() || !Configuration::get(self::CONFIG_SHOW_ON_CHECKOUT)) {
            return '';
        }

        $cart = $this->context->cart;
        if (!($cart instanceof Cart) || $cart->nbProducts() <= 0 || $cart->isVirtualCart()) {
            return '';
        }

        $view_data = HsMsCartService::buildCheckoutAddressViewData($cart, $this->context);
        $this->context->smarty->assign([
            'hsms' => $view_data,
        ]);

        return $this->display(__FILE__, 'views/templates/hook/checkout_addresses.tpl');
    }

    /**
     * Render per-address carrier selection groups in Checkout Step 3 (Shipping Method).
     *
     * @param array $params
     *
     * @return string
     */
    public function hookDisplayBeforeCarrier(array $params)
    {
        $cart = isset($params['cart']) ? $params['cart'] : $this->context->cart;
        if (!HsMsCartService::isCartMultiShipping($cart) || $cart->isVirtualCart()) {
            return '';
        }

        $view_data = HsMsCartService::buildCheckoutShippingViewData($cart, $this->context);
        if (count($view_data['groups']) < 2) {
            return '';
        }

        $this->context->smarty->assign([
            'hsms_shipping' => $view_data,
        ]);

        return $this->display(__FILE__, 'views/templates/hook/checkout_shipping.tpl');
    }

    /**
     * Display split sub-order breakdown on the Order Confirmation page.
     *
     * @param array $params
     *
     * @return string
     */
    public function hookDisplayOrderConfirmation(array $params)
    {
        $order = isset($params['order']) ? $params['order'] : null;
        if (!$order instanceof Order) {
            $id_order = (int) Tools::getValue('id_order', 0);
            if ($id_order > 0) {
                $order = new Order($id_order);
            }
        }
        if (!($order instanceof Order) || !Validate::isLoadedObject($order)) {
            return '';
        }

        $siblings = HsMsCartService::getSiblingOrdersByReference(
            $order->reference,
            (int) $this->context->language->id,
            $this->context,
            (int) $order->id
        );

        if (count($siblings) < 2) {
            return '';
        }

        $this->context->smarty->assign([
            'hsms_reference' => $order->reference,
            'hsms_orders' => $siblings,
        ]);

        return $this->display(__FILE__, 'views/templates/hook/order_confirmation.tpl');
    }

    /**
     * Display related sub-orders on the Customer Order Detail page.
     *
     * @param array $params
     *
     * @return string
     */
    public function hookDisplayOrderDetail(array $params)
    {
        $order = isset($params['order']) ? $params['order'] : null;
        if (!($order instanceof Order) || !Validate::isLoadedObject($order)) {
            return '';
        }

        $siblings = HsMsCartService::getSiblingOrdersByReference(
            $order->reference,
            (int) $this->context->language->id,
            $this->context,
            (int) $order->id
        );

        if (count($siblings) < 2) {
            return '';
        }

        $this->context->smarty->assign([
            'hsms_reference' => $order->reference,
            'hsms_orders' => $siblings,
        ]);

        return $this->display(__FILE__, 'views/templates/hook/order_detail.tpl');
    }

    /**
     * Back Office Order View (PS 1.7.7+, PS 8, PS 9 Symfony Order Page).
     *
     * @param array $params
     *
     * @return string
     */
    public function hookDisplayAdminOrderMainBottom(array $params)
    {
        return $this->renderAdminOrderGroup($params);
    }

    /**
     * Back Office Order View fallback (PS 1.7.0 - 1.7.6 legacy Order Page).
     *
     * @param array $params
     *
     * @return string
     */
    public function hookDisplayAdminOrder(array $params)
    {
        if (version_compare(_PS_VERSION_, '1.7.7.0', '>=')) {
            return '';
        }

        return $this->renderAdminOrderGroup($params);
    }

    /**
     * Shared renderer for Back Office related sub-orders panel.
     *
     * @param array $params
     *
     * @return string
     */
    protected function renderAdminOrderGroup(array $params)
    {
        $id_order = isset($params['id_order']) ? (int) $params['id_order'] : 0;
        if ($id_order <= 0) {
            return '';
        }

        $order = new Order($id_order);
        if (!Validate::isLoadedObject($order)) {
            return '';
        }

        $siblings = HsMsCartService::getSiblingOrdersByReference(
            $order->reference,
            (int) $this->context->language->id,
            $this->context,
            $id_order
        );

        if (count($siblings) < 2) {
            return '';
        }

        foreach ($siblings as &$sibling) {
            $sibling['admin_url'] = $this->context->link->getAdminLink(
                'AdminOrders',
                true,
                [],
                ['id_order' => (int) $sibling['id_order'], 'vieworder' => 1]
            );
        }
        unset($sibling);

        $this->context->smarty->assign([
            'hsms_reference' => $order->reference,
            'hsms_orders' => $siblings,
        ]);

        return $this->display(__FILE__, 'views/templates/admin/admin_order_group.tpl');
    }
}
