{**
 * Multi Shipping Pro for PrestaShop 1.7, 8 & 9
 *
 * @author    PrestaMonster
 * @copyright PrestaMonster
 * @license   http://opensource.org/licenses/afl-3.0.php  Academic Free License (AFL 3.0)
 *}

<div class="hsms-order-group card">
  <div class="card-block">
    <h3 class="hsms-order-group-title">
      {l s='Related Shipments for Reference %s' sprintf=[$hsms_reference] mod='hsmultishippingpro'}
    </h3>
    <div class="hsms-order-table-wrap">
      <table class="table table-bordered hsms-order-table">
        <thead>
          <tr>
            <th>{l s='Order #' mod='hsmultishippingpro'}</th>
            <th>{l s='Delivery Address' mod='hsmultishippingpro'}</th>
            <th>{l s='Carrier' mod='hsmultishippingpro'}</th>
            <th>{l s='Status' mod='hsmultishippingpro'}</th>
            <th>{l s='Total' mod='hsmultishippingpro'}</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          {foreach from=$hsms_orders item=sub}
            <tr{if $sub.is_current} class="hsms-current-order-row"{/if}>
              <td>#{$sub.id_order|intval}</td>
              <td>
                <strong>{$sub.address_alias|escape:'html':'UTF-8'}</strong>
                <div>{$sub.address_summary|escape:'html':'UTF-8'}</div>
              </td>
              <td>{$sub.carrier_name|escape:'html':'UTF-8'}</td>
              <td>{$sub.state_name|escape:'html':'UTF-8'}</td>
              <td>{$sub.total_paid|escape:'html':'UTF-8'}</td>
              <td>
                {if $sub.is_current}
                  <span class="hsms-current-badge">{l s='Viewing' mod='hsmultishippingpro'}</span>
                {else}
                  <a href="{$sub.fo_url|escape:'html':'UTF-8'}">{l s='View' mod='hsmultishippingpro'}</a>
                {/if}
              </td>
            </tr>
          {/foreach}
        </tbody>
      </table>
    </div>
  </div>
</div>
