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

class AdminHsMultiShippingProController extends ModuleAdminController
{
    public function __construct()
    {
        $this->bootstrap = true;
        $this->display = 'view';

        parent::__construct();

        $title = ($this->module instanceof HsMultiShippingPro && isset($this->module->i18n['module_display_name']))
            ? $this->module->i18n['module_display_name']
            : 'Multi Shipping Pro';
        $this->meta_title = $title;
        $this->toolbar_title = $title;
    }

    /**
     * Render the module configuration view directly inside Shipping > Multi Shipping Pro.
     */
    public function initContent()
    {
        parent::initContent();

        if (!$this->module instanceof HsMultiShippingPro || !Validate::isLoadedObject($this->module)) {
            $this->errors[] = ($this->module instanceof HsMultiShippingPro && isset($this->module->i18n['module_not_loaded']))
                ? $this->module->i18n['module_not_loaded']
                : 'Module Multi Shipping Pro is not loaded.';

            return;
        }

        $this->context->smarty->assign([
            'content' => $this->module->getContent(),
        ]);
    }
}
