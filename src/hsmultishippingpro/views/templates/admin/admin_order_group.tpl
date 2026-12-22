{**
 * Multi Shipping Pro for PrestaShop 1.7, 8 & 9
 *
 * @author    PrestaMonster
 * @copyright PrestaMonster
 * @license   http://opensource.org/licenses/afl-3.0.php  Academic Free License (AFL 3.0)
 *}

<div class="card mt-3 panel hsms-admin-card">
  <div class="card-header panel-heading hsms-admin-header">
    <i class="material-icons">local_shipping</i>
    <span>{l s='Multi-Address Order Group (Reference: %s)' sprintf=[$hsms_reference] mod='hsmultishippingpro'}</span>
  </div>
  <div class="card-body">
    <p class="hsms-admin-desc">
      {l s='This order is part of a multi-address checkout split into %d linked sub-orders.' sprintf=[$hsms_orders|count] mod='hsmultishippingpro'}
    </p>
    <div class="table-responsive">
      <table class="table table-bordered table-hover hsms-admin-table mb-0">
        <thead>
          <tr>
            <th>{l s='Order ID' mod='hsmultishippingpro'}</th>
            <th>{l s='Delivery Address' mod='hsmultishippingpro'}</th>
            <th>{l s='Carrier' mod='hsmultishippingpro'}</th>
            <th>{l s='Items' mod='hsmultishippingpro'}</th>
            <th>{l s='Status' mod='hsmultishippingpro'}</th>
            <th>{l s='Shipping' mod='hsmultishippingpro'}</th>
            <th>{l s='Total' mod='hsmultishippingpro'}</th>
            <th>{l s='Action' mod='hsmultishippingpro'}</th>
          </tr>
        </thead>
        <tbody>
          {foreach from=$hsms_orders item=sub}
            <tr{if $sub.is_current} class="table-active"{/if}>
              <td><strong>#{$sub.id_order|intval}</strong></td>
              <td>
                <strong>{$sub.address_alias|escape:'html':'UTF-8'}</strong><br />
                <small class="text-muted">{$sub.address_summary|escape:'html':'UTF-8'}</small>
              </td>
              <td>{$sub.carrier_name|escape:'html':'UTF-8'}</td>
              <td>
                {foreach from=$sub.items item=it}
                  <div>{$it.quantity|intval}&times; {$it.name|escape:'html':'UTF-8'}</div>
                {/foreach}
                {if $sub.note}
                  <div class="hsms-admin-order-note">
                    <strong>{l s='Note:' mod='hsmultishippingpro'}</strong> {$sub.note|escape:'html':'UTF-8'|nl2br}
                  </div>
                {/if}
              </td>
              <td>
                <span class="badge label hsms-admin-state-badge" style="background-color:{$sub.state_color|escape:'html':'UTF-8'};">
                  {$sub.state_name|escape:'html':'UTF-8'}
                </span>
              </td>
              <td>{$sub.total_shipping|escape:'html':'UTF-8'}</td>
              <td><strong>{$sub.total_paid|escape:'html':'UTF-8'}</strong></td>
              <td>
                {if $sub.is_current}
                  <span class="hsms-admin-current-pill">{l s='Current' mod='hsmultishippingpro'}</span>
                {else}
                  <a class="btn btn-sm btn-outline-secondary" href="{$sub.admin_url|escape:'html':'UTF-8'}">
                    {l s='View' mod='hsmultishippingpro'}
                  </a>
                {/if}
              </td>
            </tr>
          {/foreach}
        </tbody>
      </table>
    </div>
  </div>
</div>
