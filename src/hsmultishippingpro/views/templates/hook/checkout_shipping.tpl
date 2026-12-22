{**
 * Multi Shipping Pro for PrestaShop 1.7, 8 & 9
 *
 * @author    PrestaMonster
 * @copyright PrestaMonster
 * @license   http://opensource.org/licenses/afl-3.0.php  Academic Free License (AFL 3.0)
 *}

<div
  id="hsms-shipping-groups"
  class="hsms-shipping-groups"
  data-has-missing-carrier="{if $hsms_shipping.has_missing_carrier}1{else}0{/if}"
>
  <p class="hsms-shipping-intro">
    {l s='Choose a shipping option for each delivery address below.' mod='hsmultishippingpro'}
  </p>

  <div class="hsms-feedback hsms-hidden" role="alert"></div>

  {foreach from=$hsms_shipping.groups item=group}
    <div class="hsms-shipping-card" data-id-address="{$group.id_address|intval}">
      <div class="hsms-shipping-card-header">
        <div class="hsms-shipping-address">
          <strong class="hsms-address-alias">{$group.alias|escape:'html':'UTF-8'}</strong>
          <span class="hsms-address-line">
            {$group.recipient|escape:'html':'UTF-8'} &mdash; {$group.address_line|escape:'html':'UTF-8'}, {$group.city_line|escape:'html':'UTF-8'}
          </span>
        </div>
        <div class="hsms-shipping-items">
          {foreach from=$group.products item=prod name=prodLoop}
            <span class="hsms-shipping-item-chip">
              {$prod.quantity|intval}&times; {$prod.name|escape:'html':'UTF-8'}{if $prod.attributes} ({$prod.attributes|escape:'html':'UTF-8'}){/if}
            </span>
          {/foreach}
        </div>
      </div>

      <div class="hsms-shipping-card-body">
        {if $group.has_carriers}
          <div class="delivery-options hsms-delivery-options">
            {foreach from=$group.options item=opt}
              {assign var="hsms_radio_id" value="hsms_delivery_`$group.id_address`_`$opt.key`"}
              <div class="row delivery-option hsms-carrier-option{if $opt.selected} hsms-carrier-selected{/if}">
                <div class="col-sm-1">
                  <span class="custom-radio float-xs-left">
                    <input
                      type="radio"
                      class="hsms-carrier-radio"
                      name="delivery_option[{$group.id_address|intval}]"
                      id="{$hsms_radio_id|escape:'html':'UTF-8'}"
                      value="{$opt.key|escape:'html':'UTF-8'}"
                      data-id-address="{$group.id_address|intval}"
                      {if $opt.selected}checked="checked"{/if}
                    />
                    <span></span>
                  </span>
                </div>
                <label for="{$hsms_radio_id|escape:'html':'UTF-8'}" class="col-xs-10 col-sm-11 delivery-option-2">
                  <div class="row hsms-carrier-row">
                    <div class="col-sm-6 col-xs-12 hsms-carrier-col-name">
                      <div class="carrier hsms-carrier-inner{if $opt.logo} carrier-hasLogo{/if}">
                        <div class="carrier-logo hsms-carrier-logo">{if $opt.logo}<img src="{$opt.logo|escape:'html':'UTF-8'}" alt="{$opt.name|escape:'html':'UTF-8'}" loading="lazy" />{/if}</div>
                        <div class="carriere-name-container hsms-carrier-name-wrap">
                          <span class="h6 carrier-name">{$opt.name|escape:'html':'UTF-8'}</span>
                        </div>
                      </div>
                    </div>
                    <div class="col-sm-3 col-xs-12 hsms-carrier-col-delay">
                      <span class="carrier-delay">{$opt.delay|escape:'html':'UTF-8'}</span>
                    </div>
                    <div class="col-sm-3 col-xs-12 hsms-carrier-col-price">
                      <span class="carrier-price{if $opt.is_free} hsms-price-free{/if}">
                        {if $opt.is_free}
                          {l s='Free' mod='hsmultishippingpro'}
                        {else}
                          {$opt.price|escape:'html':'UTF-8'}{if $hsms_shipping.display_tax_label} {if $hsms_shipping.include_taxes}{l s='tax incl.' mod='hsmultishippingpro'}{else}{l s='tax excl.' mod='hsmultishippingpro'}{/if}{/if}
                        {/if}
                      </span>
                    </div>
                  </div>
                </label>
              </div>
              <div class="clearfix"></div>
            {/foreach}
          </div>
        {else}
          <div class="alert alert-danger hsms-no-carrier-alert">
            {l s='No carriers are available for this delivery address. Please go back to the Addresses step and choose another address.' mod='hsmultishippingpro'}
          </div>
        {/if}

        <div class="hsms-address-note">
          <div class="hsms-address-note-head">
            <label class="hsms-address-note-label" for="hsms_note_{$group.id_address|intval}">
              {l s='Order note for this address (optional)' mod='hsmultishippingpro'}
            </label>
            <span class="hsms-note-status hsms-hidden" data-status-for="{$group.id_address|intval}">
              {l s='Saved' mod='hsmultishippingpro'}
            </span>
          </div>
          <textarea
            rows="2"
            maxlength="1000"
            id="hsms_note_{$group.id_address|intval}"
            class="hsms-note-input form-control"
            name="hsms_delivery_message[{$group.id_address|intval}]"
            data-id-address="{$group.id_address|intval}"
            placeholder="{l s='Add delivery instructions or a note for this order...' mod='hsmultishippingpro'}"
          >{$group.note|escape:'html':'UTF-8'}</textarea>
        </div>
      </div>
    </div>
  {/foreach}
</div>
