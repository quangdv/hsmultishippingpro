{**
 * Multi Shipping Pro for PrestaShop 1.7, 8 & 9
 *
 * @author    PrestaMonster
 * @copyright PrestaMonster
 * @license   http://opensource.org/licenses/afl-3.0.php  Academic Free License (AFL 3.0)
 *}

<div class="hsms-cart-box card">
  <div class="card-block">
    <label class="hsms-toggle-label" for="hsms-enable-cart">
      <input
        type="checkbox"
        id="hsms-enable-cart"
        class="hsms-cart-toggle"
        value="1"
        {if $hsms_enabled}checked="checked"{/if}
      />
      <span class="hsms-toggle-text">
        {l s='I would like to specify a delivery address for each individual product.' mod='hsmultishippingpro'}
      </span>
    </label>
    <p class="hsms-hint{if !$hsms_enabled} hsms-hidden{/if}" id="hsms-cart-hint">
      {if $hsms_is_logged}
        {if $hsms_distinct_addresses > 1}
          {l s='Multi-address delivery is active (%d addresses selected). You can adjust addresses and choose a carrier for each destination during checkout.' sprintf=[$hsms_distinct_addresses] mod='hsmultishippingpro'}
        {else}
          {l s='Multi-address delivery is enabled. During the checkout Addresses step, assign each product (or split quantities) to different delivery addresses.' mod='hsmultishippingpro'}
        {/if}
      {else}
        {l s='Multi-address delivery is enabled. Sign in or create an account during checkout to assign products to multiple delivery addresses.' mod='hsmultishippingpro'}
      {/if}
    </p>
    <div class="hsms-feedback hsms-hidden" role="alert"></div>
  </div>
</div>
