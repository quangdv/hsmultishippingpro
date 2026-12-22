{**
 * Multi Shipping Pro for PrestaShop 1.7, 8 & 9
 *
 * @author    PrestaMonster
 * @copyright PrestaMonster
 * @license   http://opensource.org/licenses/afl-3.0.php  Academic Free License (AFL 3.0)
 *}

<div
  id="hsms-addresses-panel"
  class="hsms-addresses-panel"
  data-enabled="{if $hsms.enabled}1{else}0{/if}"
  data-multi-active="{if $hsms.distinct_address_count > 1}1{else}0{/if}"
  data-new-address-url="{$hsms.new_address_url|escape:'html':'UTF-8'}"
>
  <div class="hsms-toggle-bar">
    <label class="hsms-toggle-label" for="hsms-enable-checkout">
      <input
        type="checkbox"
        id="hsms-enable-checkout"
        class="hsms-checkout-toggle"
        value="1"
        {if $hsms.enabled}checked="checked"{/if}
      />
      <span class="hsms-toggle-text">
        {l s='Ship products to multiple delivery addresses' mod='hsmultishippingpro'}
      </span>
    </label>
  </div>

  <div class="hsms-feedback hsms-hidden" role="alert"></div>

  {if $hsms.enabled}
    {if !$hsms.is_logged}
      <div class="hsms-notice">
        {l s='Please complete your personal information and sign in first to assign products to multiple delivery addresses.' mod='hsmultishippingpro'}
      </div>
    {elseif $hsms.address_count < 2}
      <div class="hsms-notice">
        {l s='Add at least two delivery addresses to send products to different destinations.' mod='hsmultishippingpro'}
        <a class="hsms-add-address-link" href="{$hsms.new_address_url|escape:'html':'UTF-8'}">
          {l s='Add a new address' mod='hsmultishippingpro'}
        </a>
      </div>
    {else}
      <div class="hsms-address-matrix">
        <div class="hsms-matrix-header">
          <div class="hsms-col-product">{l s='Product' mod='hsmultishippingpro'}</div>
          <div class="hsms-col-qty">{l s='Qty' mod='hsmultishippingpro'}</div>
          <div class="hsms-col-address">{l s='Shipping address' mod='hsmultishippingpro'}</div>
        </div>

        {foreach from=$hsms.items item=item}
          {foreach from=$item.allocations item=alloc name=allocLoop}
            <div
              class="hsms-matrix-row{if $smarty.foreach.allocLoop.first} hsms-row-first{else} hsms-row-split{/if}"
              data-id-allocation="{$alloc.id_allocation|intval}"
            >
              <div class="hsms-col-product">
                <div class="hsms-product-cell">
                  {if $item.image_url}
                    <img
                      class="hsms-product-thumb"
                      src="{$item.image_url|escape:'html':'UTF-8'}"
                      alt="{$item.name|escape:'html':'UTF-8'}"
                      loading="lazy"
                    />
                  {/if}
                  <div class="hsms-product-meta">
                    <a class="hsms-product-name" href="{$item.product_url|escape:'html':'UTF-8'}">
                      {$item.name|escape:'html':'UTF-8'}
                    </a>
                    {if $item.attributes}
                      <span class="hsms-product-attr">{$item.attributes|escape:'html':'UTF-8'}</span>
                    {/if}
                    {if $item.is_virtual}
                      <span class="hsms-badge-virtual">{l s='Virtual' mod='hsmultishippingpro'}</span>
                    {/if}
                  </div>
                </div>
              </div>

              <div class="hsms-col-qty">
                <div class="hsms-qty-control">
                  <button
                    type="button"
                    class="hsms-qty-btn hsms-qty-minus"
                    data-id-allocation="{$alloc.id_allocation|intval}"
                    data-can-zero="{if $alloc.can_remove}1{else}0{/if}"
                    aria-label="{l s='Decrease quantity' mod='hsmultishippingpro'}"
                  >-</button>
                  <input
                    type="number"
                    min="{if $alloc.can_remove}0{else}1{/if}"
                    value="{$alloc.quantity|intval}"
                    class="hsms-qty-input"
                    data-id-allocation="{$alloc.id_allocation|intval}"
                    data-prev-qty="{$alloc.quantity|intval}"
                    aria-label="{l s='Quantity' mod='hsmultishippingpro'}"
                  />
                  <button
                    type="button"
                    class="hsms-qty-btn hsms-qty-plus"
                    data-id-allocation="{$alloc.id_allocation|intval}"
                    aria-label="{l s='Increase quantity' mod='hsmultishippingpro'}"
                  >+</button>
                </div>
              </div>

              <div class="hsms-col-address">
                <select
                  class="hsms-address-select form-control"
                  data-id-allocation="{$alloc.id_allocation|intval}"
                  data-prev-address="{$alloc.id_address_delivery|intval}"
                  aria-label="{l s='Shipping address' mod='hsmultishippingpro'}"
                >
                  <option value="-1">{l s='Create a new address' mod='hsmultishippingpro'}</option>
                  {foreach from=$hsms.addresses item=addr}
                    <option
                      value="{$addr.id_address|intval}"
                      {if $addr.id_address == $alloc.id_address_delivery}selected="selected"{/if}
                    >
                      {$addr.label|escape:'html':'UTF-8'}
                    </option>
                  {/foreach}
                  {if $alloc.can_duplicate}
                    <option value="-2">{l s='Ship to multiple addresses' mod='hsmultishippingpro'}</option>
                  {/if}
                </select>
                {if $alloc.can_split || $alloc.can_remove}
                  <div class="hsms-row-links">
                    {if $alloc.can_split}
                      <button
                        type="button"
                        class="hsms-link-btn hsms-btn-split"
                        data-id-allocation="{$alloc.id_allocation|intval}"
                      >
                        {l s='Split 1 existing unit to another address' mod='hsmultishippingpro'}
                      </button>
                    {/if}
                    {if $alloc.can_remove}
                      <button
                        type="button"
                        class="hsms-link-btn hsms-link-danger hsms-btn-remove"
                        data-id-allocation="{$alloc.id_allocation|intval}"
                      >
                        <i class="material-icons hsms-icon-delete" aria-hidden="true">&#xE872;</i>
                        <span>{l s='Remove' mod='hsmultishippingpro'}</span>
                      </button>
                    {/if}
                  </div>
                {/if}
              </div>
            </div>
          {/foreach}
        {/foreach}

        <div class="hsms-matrix-footer">
          <a class="hsms-add-address-link" href="{$hsms.new_address_url|escape:'html':'UTF-8'}">
            + {l s='Add a new delivery address' mod='hsmultishippingpro'}
          </a>
          <span class="hsms-summary-badge">
            {if $hsms.distinct_address_count > 1}
              {l s='Shipping to %d separate addresses' sprintf=[$hsms.distinct_address_count] mod='hsmultishippingpro'}
            {else}
              {l s='All products currently assigned to 1 address' mod='hsmultishippingpro'}
            {/if}
          </span>
        </div>
      </div>
    {/if}
  {/if}
</div>
