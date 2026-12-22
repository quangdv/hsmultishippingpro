/**
 * Checkout Step 2 (Addresses): matrix placement, native selector hiding,
 * toggle, address change, PS 1.6 duplicate (-2), split, qty +/-, and remove handlers.
 */

import { getConfig, showFeedback, postAction, setBusy } from './core';

export function syncNativeAddressVisibility() {
  const panel = document.getElementById('hsms-addresses-panel');
  if (!panel) {
    return;
  }

  const enabled = panel.getAttribute('data-enabled') === '1';
  const has_matrix = !!panel.querySelector('.hsms-address-matrix');
  const delivery_addresses = document.getElementById('delivery-addresses');
  const delivery_add_link = delivery_addresses ? delivery_addresses.nextElementSibling : null;

  if (delivery_addresses) {
    if (enabled && has_matrix) {
      delivery_addresses.classList.add('hsms-native-hidden');
      if (delivery_add_link && delivery_add_link.classList && delivery_add_link.classList.contains('add-address')) {
        delivery_add_link.classList.add('hsms-native-hidden');
      }
    } else {
      delivery_addresses.classList.remove('hsms-native-hidden');
      if (delivery_add_link && delivery_add_link.classList && delivery_add_link.classList.contains('add-address')) {
        delivery_add_link.classList.remove('hsms-native-hidden');
      }
    }
  }
}

export function placeAddressPanelAboveContinue() {
  const panel = document.getElementById('hsms-addresses-panel');
  if (!panel) {
    return;
  }
  const continue_btn = document.querySelector('#checkout-addresses-step button[name="confirm-addresses"]');
  const continue_wrap = continue_btn ? continue_btn.closest('.clearfix') : null;
  if (continue_wrap && continue_wrap.parentNode && panel.nextElementSibling !== continue_wrap) {
    continue_wrap.parentNode.insertBefore(panel, continue_wrap);
  }
}

function refreshCartPageSummary() {
  const summary = document.getElementById('js-checkout-summary');
  const refresh_url = summary ? summary.getAttribute('data-refresh-url') : '';
  if (!refresh_url) {
    return;
  }
  fetch(refresh_url, {
    method: 'POST',
    credentials: 'same-origin',
    headers: {
      'X-Requested-With': 'XMLHttpRequest',
    },
  })
    .then((resp) => resp.json())
    .then((json) => {
      if (json && json.preview) {
        const tmp = document.createElement('div');
        tmp.innerHTML = json.preview;
        const next_summary = tmp.querySelector('#js-checkout-summary') || tmp.firstElementChild;
        if (next_summary) {
          summary.outerHTML = next_summary.outerHTML;
        }
      }
    })
    .catch(() => {
      // Non-blocking refresh
    });
}

function replaceAddressPanel(html, should_refresh_summary) {
  const existing = document.getElementById('hsms-addresses-panel');
  if (!existing || !html) {
    return;
  }
  const wrapper = document.createElement('div');
  wrapper.innerHTML = html.trim();
  const next_panel = wrapper.firstElementChild;
  if (next_panel) {
    existing.parentNode.replaceChild(next_panel, existing);
    placeAddressPanelAboveContinue();
    syncNativeAddressVisibility();
    if (should_refresh_summary) {
      refreshCartPageSummary();
    }
  }
}

export function handleCheckoutToggle(target) {
  const panel = document.getElementById('hsms-addresses-panel');
  showFeedback(panel, '');
  setBusy(panel, true);
  postAction({
    action: 'toggleMultiShipping',
    enabled: target.checked ? 1 : 0,
  })
    .then((data) => {
      replaceAddressPanel(data.addressHtml, false);
    })
    .catch((err) => {
      target.checked = !target.checked;
      showFeedback(panel, err.message);
    })
    .finally(() => {
      setBusy(panel, false);
    });
}

export function handleAddressSelectChange(target) {
  const addr_panel = document.getElementById('hsms-addresses-panel');
  const prev_address = target.getAttribute('data-prev-address');
  const selected_val = String(target.value);

  // PS 1.6 parity: "-1" = Create a new address
  if (selected_val === '-1') {
    const new_url = addr_panel ? addr_panel.getAttribute('data-new-address-url') : '';
    if (new_url) {
      window.location.href = new_url;
      return;
    }
    if (prev_address !== null) {
      target.value = prev_address;
    }
    return;
  }

  // PS 1.6 parity: "-2" = Ship to multiple addresses (duplicate product with qty 1 onto next unused address)
  if (selected_val === '-2') {
    showFeedback(addr_panel, '');
    setBusy(addr_panel, true);
    postAction({
      action: 'duplicateToAddress',
      id_allocation: target.getAttribute('data-id-allocation'),
    })
      .then((data) => {
        replaceAddressPanel(data.addressHtml, true);
      })
      .catch((err) => {
        if (prev_address !== null) {
          target.value = prev_address;
        }
        showFeedback(addr_panel, err.message);
      })
      .finally(() => {
        setBusy(addr_panel, false);
      });
    return;
  }

  showFeedback(addr_panel, '');
  setBusy(addr_panel, true);
  postAction({
    action: 'updateAddress',
    id_allocation: target.getAttribute('data-id-allocation'),
    id_address_delivery: selected_val,
  })
    .then((data) => {
      replaceAddressPanel(data.addressHtml, false);
    })
    .catch((err) => {
      if (prev_address !== null) {
        target.value = prev_address;
      }
      showFeedback(addr_panel, err.message);
    })
    .finally(() => {
      setBusy(addr_panel, false);
    });
}

export function handleQuantityInputChange(target) {
  const qty_panel = document.getElementById('hsms-addresses-panel');
  const prev_qty = target.getAttribute('data-prev-qty');
  const new_qty = parseInt(target.value, 10);
  let min_qty = parseInt(target.getAttribute('min'), 10);
  if (isNaN(min_qty)) {
    min_qty = 1;
  }
  if (isNaN(new_qty) || new_qty < min_qty) {
    target.value = prev_qty || '1';
    return;
  }
  showFeedback(qty_panel, '');
  setBusy(qty_panel, true);
  postAction({
    action: 'updateQuantity',
    id_allocation: target.getAttribute('data-id-allocation'),
    quantity: new_qty,
  })
    .then((data) => {
      replaceAddressPanel(data.addressHtml, true);
    })
    .catch((err) => {
      if (prev_qty !== null) {
        target.value = prev_qty;
      }
      showFeedback(qty_panel, err.message);
    })
    .finally(() => {
      setBusy(qty_panel, false);
    });
}

export function handleSplitButtonClick(split_btn) {
  const panel = document.getElementById('hsms-addresses-panel');
  showFeedback(panel, '');
  setBusy(panel, true);
  postAction({
    action: 'splitAllocation',
    id_allocation: split_btn.getAttribute('data-id-allocation'),
    split_qty: 1,
  })
    .then((data) => {
      replaceAddressPanel(data.addressHtml, false);
    })
    .catch((err) => {
      showFeedback(panel, err.message);
    })
    .finally(() => {
      setBusy(panel, false);
    });
}

export function handleRemoveButtonClick(remove_btn) {
  const cfg = getConfig();
  const msg = (cfg && cfg.i18n && cfg.i18n.confirmRemoveSplit)
    ? cfg.i18n.confirmRemoveSplit
    : 'Remove this delivery address?';
  if (!window.confirm(msg)) {
    return;
  }
  const rm_panel = document.getElementById('hsms-addresses-panel');
  showFeedback(rm_panel, '');
  setBusy(rm_panel, true);
  postAction({
    action: 'removeAllocation',
    id_allocation: remove_btn.getAttribute('data-id-allocation'),
  })
    .then((data) => {
      replaceAddressPanel(data.addressHtml, false);
    })
    .catch((err) => {
      showFeedback(rm_panel, err.message);
    })
    .finally(() => {
      setBusy(rm_panel, false);
    });
}

export function handleQtyStepClick(qty_btn) {
  const row = qty_btn.closest('.hsms-matrix-row');
  const input = row ? row.querySelector('.hsms-qty-input') : null;
  if (!input) {
    return;
  }
  const current = parseInt(input.value, 10) || 1;
  const next = qty_btn.classList.contains('hsms-qty-plus') ? current + 1 : current - 1;
  const can_zero = qty_btn.getAttribute('data-can-zero') === '1';
  if (next < (can_zero ? 0 : 1)) {
    return;
  }
  input.value = String(next);
  input.dispatchEvent(new Event('change', { bubbles: true }));
}
