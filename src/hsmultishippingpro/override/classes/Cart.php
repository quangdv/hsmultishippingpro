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

class Cart extends CartCore
{
    /**
     * Check whether the hsmultishippingpro service is available and enabled.
     *
     * @return bool
     */
    protected function isHsMultiShippingActive()
    {
        if (!Module::isEnabled('hsmultishippingpro')) {
            return false;
        }

        $service_path = _PS_MODULE_DIR_ . 'hsmultishippingpro/classes/HsMsCartService.php';
        if (!file_exists($service_path)) {
            return false;
        }

        require_once $service_path;

        return class_exists('HsMsCartService') && HsMsCartService::isCartMultiShipping($this);
    }

    /**
     * {@inheritdoc}
     */
    public function isMultiAddressDelivery()
    {
        if ($this->isHsMultiShippingActive()) {
            return true;
        }

        return parent::isMultiAddressDelivery();
    }

    /**
     * {@inheritdoc}
     */
    public function getAddressCollection()
    {
        if ($this->isHsMultiShippingActive()) {
            $collection = HsMsCartService::getAddressCollection($this);
            if (!empty($collection)) {
                return $collection;
            }
        }

        return parent::getAddressCollection();
    }

    /**
     * {@inheritdoc}
     */
    public function getPackageList($flush = false)
    {
        if ($this->isHsMultiShippingActive()) {
            $packages = HsMsCartService::buildPackageList($this, $flush);
            if (!empty($packages)) {
                return $packages;
            }
        }

        return parent::getPackageList($flush);
    }

    /**
     * {@inheritdoc}
     */
    public function getPackageShippingCost($id_carrier = null, $use_tax = true, ?Country $default_country = null, $product_list = null, $id_zone = null, bool $keepOrderPrices = false)
    {
        if ($this->isHsMultiShippingActive() && is_array($product_list) && !empty($product_list)) {
            $package_address_id = HsMsCartService::resolvePackageAddressId($this, $product_list);
            if ($package_address_id > 0 && $package_address_id !== (int) $this->id_address_delivery) {
                $address = new Address($package_address_id);
                if (Validate::isLoadedObject($address)) {
                    $package_country = new Country((int) $address->id_country);
                    $package_zone = (int) Address::getZoneById($package_address_id);
                    $orig_address_id = (int) $this->id_address_delivery;
                    $this->id_address_delivery = $package_address_id;
                    try {
                        return parent::getPackageShippingCost(
                            $id_carrier,
                            $use_tax,
                            $package_country,
                            $product_list,
                            $package_zone,
                            $keepOrderPrices
                        );
                    } finally {
                        $this->id_address_delivery = $orig_address_id;
                    }
                }
            }
        }

        return parent::getPackageShippingCost(
            $id_carrier,
            $use_tax,
            $default_country,
            $product_list,
            $id_zone,
            $keepOrderPrices
        );
    }

    /**
     * {@inheritdoc}
     */
    public function getTotalShippingCost($delivery_option = null, $use_tax = true, ?Country $default_country = null)
    {
        if ($this->isHsMultiShippingActive()) {
            // Avoid forcing a single cookie country when packages target different countries.
            if ($delivery_option === null) {
                $delivery_option = $this->getDeliveryOption(null, false, false);
            }
            $delivery_option_list = $this->getDeliveryOptionList(null);
            $total_with_tax = 0.0;
            $total_without_tax = 0.0;

            if (is_array($delivery_option)) {
                foreach ($delivery_option as $id_address => $option_key) {
                    if (!isset($delivery_option_list[$id_address][$option_key])) {
                        continue;
                    }
                    $total_with_tax += (float) $delivery_option_list[$id_address][$option_key]['total_price_with_tax'];
                    $total_without_tax += (float) $delivery_option_list[$id_address][$option_key]['total_price_without_tax'];
                }
            }

            return $use_tax ? $total_with_tax : $total_without_tax;
        }

        return parent::getTotalShippingCost($delivery_option, $use_tax, $default_country);
    }
}
