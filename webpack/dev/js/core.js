/**
 * Core configuration, feedback banner, AJAX helper, and busy-state utilities.
 */

export function getConfig() {
  return window.hsMsConfig || null;
}

export function showFeedback(container, message) {
  if (!container) {
    return;
  }
  const box = container.querySelector('.hsms-feedback');
  if (!box) {
    return;
  }
  if (!message) {
    box.textContent = '';
    box.classList.add('hsms-hidden');
    return;
  }
  box.textContent = message;
  box.classList.remove('hsms-hidden');
}

export function postAction(params) {
  const cfg = getConfig();
  if (!cfg || !cfg.ajaxUrl) {
    return Promise.reject(new Error('Missing module configuration.'));
  }

  const body = new URLSearchParams();
  body.append('ajax', '1');
  body.append('token', cfg.token || '');

  Object.keys(params).forEach((key) => {
    const val = params[key];
    if (val !== undefined && val !== null) {
      body.append(key, String(val));
    }
  });

  return fetch(cfg.ajaxUrl, {
    method: 'POST',
    credentials: 'same-origin',
    headers: {
      'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
      'X-Requested-With': 'XMLHttpRequest',
    },
    body: body.toString(),
  }).then((response) => {
    return response.json().then((data) => {
      if (!response.ok || !data || data.success === false) {
        const error_msg = (data && data.error)
          ? data.error
          : (cfg.i18n ? cfg.i18n.errorGeneric : 'Request failed.');
        throw new Error(error_msg);
      }
      return data;
    });
  });
}

export function setBusy(el, busy) {
  if (!el) {
    return;
  }
  if (busy) {
    el.classList.add('hsms-is-busy');
  } else {
    el.classList.remove('hsms-is-busy');
  }
}
