/**
 * Multi Shipping Pro — Webpack 5 entry point.
 */

import { handleCartToggle } from './cart';
import {
  syncNativeAddressVisibility,
  placeAddressPanelAboveContinue,
  handleCheckoutToggle,
  handleAddressSelectChange,
  handleQuantityInputChange,
  handleSplitButtonClick,
  handleRemoveButtonClick,
  handleQtyStepClick,
} from './addresses';
import {
  initShippingStep,
  handleCarrierChange,
  saveAddressNote,
  clearNoteTimer,
  scheduleAddressNoteSave,
} from './shipping';

function bindEvents() {
  document.addEventListener('input', (e) => {
    const target = e.target;
    if (target && target.classList.contains('hsms-note-input')) {
      scheduleAddressNoteSave(target);
    }
  });

  document.addEventListener('change', (e) => {
    const target = e.target;
    if (!target) {
      return;
    }

    if (target.classList.contains('hsms-note-input')) {
      const note_addr_id = target.getAttribute('data-id-address');
      clearNoteTimer(note_addr_id);
      saveAddressNote(target);
      return;
    }

    if (target.classList.contains('hsms-cart-toggle')) {
      handleCartToggle(target);
      return;
    }

    if (target.classList.contains('hsms-checkout-toggle')) {
      handleCheckoutToggle(target);
      return;
    }

    if (target.classList.contains('hsms-address-select')) {
      handleAddressSelectChange(target);
      return;
    }

    if (target.classList.contains('hsms-qty-input')) {
      handleQuantityInputChange(target);
      return;
    }

    if (target.classList.contains('hsms-carrier-radio')) {
      handleCarrierChange(target);
    }
  });

  document.addEventListener('click', (e) => {
    const target = e.target;
    if (!target) {
      return;
    }

    const split_btn = target.closest('.hsms-btn-split');
    if (split_btn) {
      handleSplitButtonClick(split_btn);
      return;
    }

    const remove_btn = target.closest('.hsms-btn-remove');
    if (remove_btn) {
      handleRemoveButtonClick(remove_btn);
      return;
    }

    const qty_btn = target.closest('.hsms-qty-btn');
    if (qty_btn) {
      handleQtyStepClick(qty_btn);
    }
  });
}

function init() {
  placeAddressPanelAboveContinue();
  syncNativeAddressVisibility();
  initShippingStep();
  bindEvents();

  if (window.prestashop && typeof window.prestashop.on === 'function') {
    window.prestashop.on('updatedDeliveryForm', () => {
      initShippingStep();
    });
  }
}

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', init);
} else {
  init();
}
