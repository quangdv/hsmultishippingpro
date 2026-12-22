{**
 * Multi Shipping Pro for PrestaShop 1.7, 8 & 9
 *
 * @author    PrestaMonster
 * @copyright PrestaMonster
 * @license   http://opensource.org/licenses/afl-3.0.php  Academic Free License (AFL 3.0)
 *}

<div class="panel card mt-3 hsms-admin-card">
  <div class="panel-heading card-header hsms-admin-header">
    <i class="icon-truck"></i>
    <span>{l s='Multi Shipping Pro' mod='hsmultishippingpro'}</span>
    <span class="badge badge-info hsms-admin-version">v{$hsms_module_version|escape:'html':'UTF-8'}</span>
  </div>
  <div class="card-body">
    <p class="hsms-admin-desc">
      {l s='Enable customers to assign separate delivery addresses per product, split quantities across addresses, and choose a carrier per destination during checkout on PrestaShop 1.7, 8, and 9.' mod='hsmultishippingpro'}
    </p>
    {if $hsms_overrides_disabled}
      <div class="alert alert-warning mb-0">
        {l s='PrestaShop overrides are currently disabled (Advanced Parameters > Performance). Enable overrides so Multi Shipping Pro can calculate per-address shipping and split orders automatically.' mod='hsmultishippingpro'}
      </div>
    {elseif !$hsms_override_ok}
      <div class="alert alert-danger mb-0">
        {l s='The Cart override is not active yet. Clear PrestaShop cache or reinstall the module to register override/classes/Cart.php.' mod='hsmultishippingpro'}
      </div>
    {else}
      <div class="alert alert-success mb-0">
        {l s='System check passed: Cart override is active (PrestaShop %s).' sprintf=[$hsms_ps_version] mod='hsmultishippingpro'}
      </div>
    {/if}
  </div>
</div>
