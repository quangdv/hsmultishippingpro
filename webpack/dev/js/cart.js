/**
 * Shopping Cart page multi-address toggle handler.
 */

import { showFeedback, postAction, setBusy } from './core';

export function handleCartToggle(target) {
  const box = target.closest('.hsms-cart-box');
  const hint = document.getElementById('hsms-cart-hint');
  showFeedback(box, '');
  setBusy(box, true);
  postAction({
    action: 'toggleMultiShipping',
    enabled: target.checked ? 1 : 0,
  })
    .then(() => {
      if (hint) {
        hint.classList.toggle('hsms-hidden', !target.checked);
      }
    })
    .catch((err) => {
      target.checked = !target.checked;
      showFeedback(box, err.message);
    })
    .finally(() => {
      setBusy(box, false);
    });
}
