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
      {l s='Multi-Address Shipments (Reference: %s)' sprintf=[$hsms_reference] mod='hsmultishippingpro'}
    </h3>
    <p class="hsms-order-group-intro">
      {l s='Your order has been split into %d separate shipments sharing the same reference, one for each delivery address.' sprintf=[$hsms_orders|count] mod='hsmultishippingpro'}
    </p>
    <div class="hsms-order-table-wrap">
      <table class="table table-bordered hsms-order-table">
        <thead>
          <tr>
            <th>{l s='Order #' mod='hsmultishippingpro'}</th>
            <th>{l s='Delivery Address' mod='hsmultishippingpro'}</th>
            <th>{l s='Carrier' mod='hsmultishippingpro'}</th>
            <th>{l s='Products' mod='hsmultishippingpro'}</th>
            <th>{l s='Shipping' mod='hsmultishippingpro'}</th>
            <th>{l s='Total' mod='hsmultishippingpro'}</th>
          </tr>
        </thead>
        <tbody>
          {foreach from=$hsms_orders item=sub}
            <tr>
              <td>#{$sub.id_order|intval}</td>
              <td>
                <strong>{$sub.address_alias|escape:'html':'UTF-8'}</strong><br />
                <span>{$sub.address_summary|escape:'html':'UTF-8'}</span>
              </td>
              <td>{$sub.carrier_name|escape:'html':'UTF-8'}</td>
              <td>
                {foreach from=$sub.items item=it}
                  <div>{$it.quantity|intval}&times; {$it.name|escape:'html':'UTF-8'}</div>
                {/foreach}
                {if $sub.note}
                  <div class="hsms-order-note">
                    <strong>{l s='Note:' mod='hsmultishippingpro'}</strong> {$sub.note|escape:'html':'UTF-8'|nl2br}
                  </div>
                {/if}
              </td>
              <td>{$sub.total_shipping|escape:'html':'UTF-8'}</td>
              <td><strong>{$sub.total_paid|escape:'html':'UTF-8'}</strong></td>
            </tr>
          {/foreach}
        </tbody>
      </table>
    </div>
  </div>
</div>
