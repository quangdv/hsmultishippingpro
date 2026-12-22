/**
 * Checkout Step 3 (Shipping Method): per-address carrier cards, live summary refresh,
 * and debounced per-address order note saving.
 */

import { showFeedback, postAction, setBusy } from './core';

const note_save_timers = {};

export function initShippingStep() {
  const groups = document.getElementById('hsms-shipping-groups');
  const delivery_form = document.getElementById('js-delivery');
  if (!groups || !delivery_form) {
    return;
  }

  // Place multi-address radio groups inside the native #js-delivery form so confirmDeliveryOption submits them all.
  const form_fields = delivery_form.querySelector('.form-fields');
  const order_options = delivery_form.querySelector('.order-options');
  if (form_fields && groups.parentNode !== form_fields) {
    if (order_options) {
      form_fields.insertBefore(groups, order_options);
    } else {
      form_fields.insertBefore(groups, form_fields.firstChild);
    }
  }

  // Hide & disable only the native single-address .delivery-options block (never our #hsms-shipping-groups list).
  const native_options = form_fields
    ? form_fields.querySelector(':scope > .delivery-options')
    : delivery_form.querySelector('.delivery-options:not(.hsms-delivery-options)');
  if (native_options && !native_options.classList.contains('hsms-delivery-options')) {
    native_options.classList.add('hsms-native-hidden');
    const native_inputs = native_options.querySelectorAll('input[name^="delivery_option"]');
    for (let i = 0; i < native_inputs.length; i++) {
      native_inputs[i].disabled = true;
    }
  }

  // Hide extra carrier content blocks that belong only to the single-address native view.
  const native_extras = delivery_form.querySelectorAll('.js-carrier-extra-content');
  for (let j = 0; j < native_extras.length; j++) {
    native_extras[j].classList.add('hsms-native-hidden');
  }

  // Hide the single global delivery comment box when each address card provides its own note field.
  const native_delivery_note = delivery_form.querySelector('#delivery');
  if (native_delivery_note && groups.querySelector('.hsms-note-input')) {
    native_delivery_note.classList.add('hsms-native-hidden');
  }

  // Block checkout continuation if any destination address has no available carrier.
  const has_missing = groups.getAttribute('data-has-missing-carrier') === '1';
  const continue_btn = delivery_form.querySelector('button[name="confirmDeliveryOption"]');
  if (continue_btn) {
    continue_btn.disabled = has_missing;
  }
}

function refreshCheckoutSummary(delivery_form) {
  const update_url = delivery_form ? delivery_form.getAttribute('data-url-update') : '';
  if (!update_url) {
    return;
  }

  const form_data = new URLSearchParams();
  const checked = delivery_form.querySelectorAll('.hsms-carrier-radio:checked');
  for (let i = 0; i < checked.length; i++) {
    form_data.append(checked[i].name, checked[i].value);
  }

  fetch(update_url, {
    method: 'POST',
    credentials: 'same-origin',
    headers: {
      'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
      'X-Requested-With': 'XMLHttpRequest',
    },
    body: form_data.toString(),
  })
    .then((resp) => resp.json())
    .then((json) => {
      if (json && json.preview) {
        const summary = document.getElementById('js-checkout-summary');
        if (summary) {
          const tmp = document.createElement('div');
          tmp.innerHTML = json.preview;
          const next_summary = tmp.querySelector('#js-checkout-summary') || tmp.firstElementChild;
          if (next_summary) {
            summary.outerHTML = next_summary.outerHTML;
          }
        }
      }
    })
    .catch(() => {
      // Non-blocking: shipping choice was already saved server-side.
    });
}

export function handleCarrierChange(radio) {
  const groups = document.getElementById('hsms-shipping-groups');
  const delivery_form = document.getElementById('js-delivery');
  if (!groups) {
    return;
  }

  const card = radio.closest('.hsms-shipping-card');
  if (card) {
    const labels = card.querySelectorAll('.hsms-carrier-option');
    for (let i = 0; i < labels.length; i++) {
      labels[i].classList.remove('hsms-carrier-selected');
    }
    const active_label = radio.closest('.hsms-carrier-option');
    if (active_label) {
      active_label.classList.add('hsms-carrier-selected');
    }
  }

  const params = { action: 'selectDeliveryOption' };
  const checked = groups.querySelectorAll('.hsms-carrier-radio:checked');
  for (let k = 0; k < checked.length; k++) {
    params[checked[k].name] = checked[k].value;
  }
  const notes = groups.querySelectorAll('.hsms-note-input');
  for (let n = 0; n < notes.length; n++) {
    params[notes[n].name] = notes[n].value;
  }

  showFeedback(groups, '');
  setBusy(groups, true);
  postAction(params)
    .then(() => {
      refreshCheckoutSummary(delivery_form);
    })
    .catch((err) => {
      showFeedback(groups, err.message);
    })
    .finally(() => {
      setBusy(groups, false);
    });
}

export function saveAddressNote(textarea) {
  if (!textarea) {
    return;
  }
  const address_id = textarea.getAttribute('data-id-address');
  const groups = document.getElementById('hsms-shipping-groups');
  const status_el = groups ? groups.querySelector('[data-status-for="' + address_id + '"]') : null;
  if (!address_id) {
    return;
  }

  postAction({
    action: 'saveNote',
    id_address_delivery: address_id,
    note: textarea.value,
  })
    .then(() => {
      if (status_el) {
        status_el.classList.remove('hsms-hidden');
        window.clearTimeout(note_save_timers['hide_' + address_id]);
        note_save_timers['hide_' + address_id] = window.setTimeout(() => {
          status_el.classList.add('hsms-hidden');
        }, 1800);
      }
    })
    .catch((err) => {
      showFeedback(groups, err.message);
    });
}

export function clearNoteTimer(address_id) {
  window.clearTimeout(note_save_timers[address_id]);
}

export function scheduleAddressNoteSave(target) {
  const address_id = target.getAttribute('data-id-address');
  clearNoteTimer(address_id);
  note_save_timers[address_id] = window.setTimeout(() => {
    saveAddressNote(target);
  }, 450);
}
