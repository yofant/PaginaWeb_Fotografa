(function () {
  'use strict';

  function parse(value) {
    if (typeof value === 'number') {
      return Number.isSafeInteger(value) && value >= 0 ? value : null;
    }
    if (typeof value !== 'string') return null;

    let normalized = value.trim();
    if (!normalized) return null;

    const decimalZero = normalized.match(/^(?:\d{1,3}(?:[.,]\d{3})+|\d+)[.,]00$/);
    if (decimalZero) normalized = normalized.replace(/[.,]00$/, '');

    const digits = normalized.replace(/[.,\s\u00a0\u202f]/g, '');
    if (!/^\d+$/.test(digits)) return null;

    const price = Number(digits);
    return Number.isSafeInteger(price) && price >= 0 ? price : null;
  }

  function format(value) {
    const price = parse(value);
    if (price === null) return '—';
    return new Intl.NumberFormat('es-CO', { maximumFractionDigits: 0 }).format(price);
  }

  document.addEventListener('focusin', function (event) {
    const input = event.target.closest('[data-price-input]');
    if (!input) return;
    const price = parse(input.value);
    if (price !== null) input.value = String(price);
  });

  document.addEventListener('focusout', function (event) {
    const input = event.target.closest('[data-price-input]');
    if (!input) return;
    const price = parse(input.value);
    input.setAttribute('aria-invalid', String(input.value.trim() !== '' && price === null));
    if (price !== null) input.value = format(price);
  });

  window.PriceUtils = { parse, format };
})();
