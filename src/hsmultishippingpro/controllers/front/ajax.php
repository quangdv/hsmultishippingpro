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

require_once dirname(__FILE__, 3) . '/classes/HsMsAllocation.php';
require_once dirname(__FILE__, 3) . '/classes/HsMsCartService.php';

class HsMultiShippingProAjaxModuleFrontController extends ModuleFrontController
{
    public $ajax = true;
    public $ssl = true;

    /**
     * Handle AJAX requests directly without invoking parent page rendering or displayHeader hooks.
     */
    public function initContent()
    {
        $this->displayAjax();
    }

    /**
     * Route AJAX actions with CSRF validation and clean JSON responses.
     */
    public function displayAjax()
    {
        // Capture any stray notices/warnings from unrelated modules or dev mode
        // so the JSON payload stays strictly parseable.
        ob_start();

        if (!HsMsCartService::isGlobalEnabled()) {
            $this->sendJson(['success' => false, 'error' => $this->translate('module_disabled')], 400);

            return;
        }

        $expected_token = (string) Tools::getToken(false);
        $received_token = (string) Tools::getValue('token', '');
        if ($expected_token === '' || !hash_equals($expected_token, $received_token)) {
            $this->sendJson(['success' => false, 'error' => $this->translate('invalid_security_token')], 403);

            return;
        }

        $cart = $this->context->cart;
        if (!($cart instanceof Cart) || (int) $cart->id <= 0) {
            $this->sendJson(['success' => false, 'error' => $this->translate('cart_not_found')], 400);

            return;
        }

        $action = (string) Tools::getValue('action', '');

        if ($action === 'toggleMultiShipping') {
            $enabled = ((int) Tools::getValue('enabled', 0) === 1);
            HsMsAllocation::setCartState((int) $cart->id, $enabled);

            if ($enabled && (int) $cart->id_customer > 0) {
                HsMsCartService::syncCartAllocations($cart);
            }
            HsMsCartService::afterAllocationChanged($cart);

            $this->sendJson([
                'success' => true,
                'enabled' => $enabled,
                'multiShippingActive' => HsMsCartService::isCartMultiShipping($cart),
                'addressHtml' => $this->renderAddressPanel($cart),
            ]);

            return;
        }

        // All address assignment & split operations require a logged-in customer.
        if ((int) $cart->id_customer <= 0 || !$this->context->customer->isLogged()) {
            $this->sendJson(['success' => false, 'error' => $this->translate('sign_in_required')], 401);

            return;
        }

        if ($action === 'updateAddress') {
            $id_allocation = (int) Tools::getValue('id_allocation', 0);
            $id_address = (int) Tools::getValue('id_address_delivery', 0);
            $result = HsMsCartService::changeAllocationAddress($cart, $id_allocation, $id_address);
            $this->respondWithPanel($cart, $result);

            return;
        }

        if ($action === 'splitAllocation') {
            $id_allocation = (int) Tools::getValue('id_allocation', 0);
            $target_address_id = (int) Tools::getValue('id_address_target', 0);
            $split_qty = (int) Tools::getValue('split_qty', 1);
            $result = HsMsCartService::splitAllocation($cart, $id_allocation, $target_address_id, $split_qty);
            $this->respondWithPanel($cart, $result);

            return;
        }

        if ($action === 'duplicateToAddress') {
            $id_allocation = (int) Tools::getValue('id_allocation', 0);
            $target_address_id = (int) Tools::getValue('id_address_target', 0);
            $result = HsMsCartService::duplicateAllocationToAddress($cart, $id_allocation, $target_address_id);
            $this->respondWithPanel($cart, $result);

            return;
        }

        if ($action === 'updateQuantity') {
            $id_allocation = (int) Tools::getValue('id_allocation', 0);
            $quantity = (int) Tools::getValue('quantity', 0);
            $result = HsMsCartService::adjustRowCartQuantity($cart, $id_allocation, $quantity);
            $this->respondWithPanel($cart, $result);

            return;
        }

        if ($action === 'removeAllocation') {
            $id_allocation = (int) Tools::getValue('id_allocation', 0);
            $result = HsMsCartService::removeAllocation($cart, $id_allocation);
            $this->respondWithPanel($cart, $result);

            return;
        }

        if ($action === 'saveNote') {
            $id_address = (int) Tools::getValue('id_address_delivery', 0);
            $note = (string) Tools::getValue('note', '');
            $valid_addresses = HsMsAllocation::getDistinctAddressIds((int) $cart->id);

            if ($id_address <= 0 || !in_array($id_address, $valid_addresses, true)) {
                $this->sendJson(['success' => false, 'error' => $this->translate('invalid_delivery_address')], 400);

                return;
            }

            $saved = HsMsAllocation::saveNote((int) $cart->id, $id_address, $note);
            $this->sendJson([
                'success' => $saved,
                'id_address_delivery' => $id_address,
            ]);

            return;
        }

        if ($action === 'selectDeliveryOption') {
            $delivery_options = Tools::getValue('delivery_option', []);
            if (!is_array($delivery_options) || empty($delivery_options)) {
                $this->sendJson(['success' => false, 'error' => $this->translate('no_shipping_option_selected')], 400);

                return;
            }

            $submitted_notes = Tools::getValue('hsms_delivery_message', []);
            if (is_array($submitted_notes) && !empty($submitted_notes)) {
                HsMsCartService::saveSubmittedNotes($cart, $submitted_notes);
            }

            $sanitized = [];
            $valid_addresses = HsMsAllocation::getDistinctAddressIds((int) $cart->id);
            foreach ($delivery_options as $addr_id => $opt_key) {
                $addr_id = (int) $addr_id;
                if ($addr_id > 0 && in_array($addr_id, $valid_addresses, true) && is_string($opt_key)) {
                    $sanitized[$addr_id] = $opt_key;
                }
            }

            if (!empty($sanitized)) {
                $cart->setDeliveryOption($sanitized);
                $cart->update();
            }

            $shipping_total_tax_incl = (float) $cart->getTotalShippingCost($sanitized, true);
            $shipping_total_tax_excl = (float) $cart->getTotalShippingCost($sanitized, false);

            $this->sendJson([
                'success' => true,
                'selected' => $sanitized,
                'shipping_total_tax_incl' => HsMsCartService::formatPrice($shipping_total_tax_incl, $this->context),
                'shipping_total_tax_excl' => HsMsCartService::formatPrice($shipping_total_tax_excl, $this->context),
            ]);

            return;
        }

        $this->sendJson(['success' => false, 'error' => $this->translate('unknown_action')], 400);
    }

    /**
     * Resolve a translated message from the module's centralized initTranslations() dictionary.
     *
     * @param string $key
     *
     * @return string
     */
    protected function translate($key)
    {
        if ($this->module instanceof HsMultiShippingPro && isset($this->module->i18n[$key])) {
            return (string) $this->module->i18n[$key];
        }

        return (string) $key;
    }

    /**
     * Return updated address assignment panel HTML alongside operation status.
     *
     * @param Cart $cart
     * @param array $result
     */
    protected function respondWithPanel(Cart $cart, array $result)
    {
        if (empty($result['success'])) {
            $error_key = isset($result['error_code']) ? (string) $result['error_code'] : 'error_generic';
            $result['error'] = $this->translate($error_key);
            $this->sendJson($result, 400);

            return;
        }

        $this->sendJson([
            'success' => true,
            'multiShippingActive' => HsMsCartService::isCartMultiShipping($cart),
            'distinctAddressCount' => HsMsAllocation::countDistinctAddresses((int) $cart->id),
            'addressHtml' => $this->renderAddressPanel($cart),
        ]);
    }

    /**
     * Render Checkout Step 2 multi-address matrix partial.
     *
     * @param Cart $cart
     *
     * @return string
     */
    protected function renderAddressPanel(Cart $cart)
    {
        $view_data = HsMsCartService::buildCheckoutAddressViewData($cart, $this->context);
        $this->context->smarty->assign([
            'hsms' => $view_data,
        ]);

        return $this->context->smarty->fetch(
            _PS_MODULE_DIR_ . 'hsmultishippingpro/views/templates/hook/checkout_addresses.tpl'
        );
    }

    /**
     * Send JSON payload and terminate cleanly.
     *
     * @param array $payload
     * @param int $status_code
     */
    protected function sendJson(array $payload, $status_code = 200)
    {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        if (!headers_sent()) {
            http_response_code((int) $status_code);
            header('Content-Type: application/json; charset=UTF-8');
        }
        echo json_encode($payload);
        exit;
    }
}
