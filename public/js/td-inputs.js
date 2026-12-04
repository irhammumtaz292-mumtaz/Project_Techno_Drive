(function () {
  'use strict';

  function digitsOnly(str) {
    return String(str == null ? '' : str).replace(/[^\d]/g, '');
  }

  function formatThousands(digits) {
    if (!digits) return '';
    var normalized = digits.replace(/^0+(?=\d)/, '');
    return normalized.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
  }

  function normalizeNumericValue(raw) {
    if (raw === null || raw === undefined || raw === '') return '';
    var str = String(raw).trim();
    if (/^\d{1,3}(\.\d{3})+$/.test(str)) {
      return str.replace(/\./g, '');
    }
    var num = Math.round(Number(str));
    if (Number.isNaN(num) || num < 0) return digitsOnly(str);
    return String(num);
  }

  function syncMoneyPair(displayInput, rawDigits) {
    var wrap = displayInput.closest('.td-money-field');
    var hidden = wrap ? wrap.querySelector('.td-money-value') : null;
    var digits = digitsOnly(rawDigits).slice(0, 13);
    if (digits !== '') {
      digits = digits.replace(/^0+(?=\d)/, '');
    }
    displayInput.value = formatThousands(digits);
    if (hidden) {
      hidden.value = digits;
    }
  }

  function initMoneyInput(displayInput) {
    if (displayInput.dataset.tdMoneyBound === '1') return;
    displayInput.dataset.tdMoneyBound = '1';

    var wrap = displayInput.closest('.td-money-field');
    var hidden = wrap ? wrap.querySelector('.td-money-value') : null;
    var initial = hidden && hidden.value !== '' ? hidden.value : displayInput.value;
    syncMoneyPair(displayInput, normalizeNumericValue(initial));

    displayInput.addEventListener('input', function () {
      syncMoneyPair(displayInput, displayInput.value);
    });

    displayInput.addEventListener('blur', function () {
      if (displayInput.value === '' && displayInput.dataset.defaultZero === '1') {
        syncMoneyPair(displayInput, '0');
      } else {
        syncMoneyPair(displayInput, displayInput.value);
      }
    });
  }

  function initQtyInput(qtyInput) {
    if (qtyInput.dataset.tdQtyBound === '1') return;
    qtyInput.dataset.tdQtyBound = '1';

    qtyInput.addEventListener('keydown', function (e) {
      if (['.', ',', 'e', 'E', '+', '-'].indexOf(e.key) !== -1) {
        e.preventDefault();
      }
    });

    qtyInput.addEventListener('input', function () {
      var clean = digitsOnly(qtyInput.value).replace(/^0+(?=\d)/, '').slice(0, 9);
      qtyInput.value = clean;
    });

    qtyInput.addEventListener('blur', function () {
      var n = parseInt(digitsOnly(qtyInput.value), 10);
      qtyInput.value = Number.isNaN(n) || n < 1 ? '1' : String(n);
    });
  }

  function bindAll(root) {
    var scope = root || document;
    scope.querySelectorAll('.td-money-display').forEach(initMoneyInput);
    scope.querySelectorAll('.td-qty-input').forEach(initQtyInput);
  }

  window.TDInputs = {
    bindAll: bindAll,
    setMoney: function (displayInput, value) {
      if (!displayInput) return;
      initMoneyInput(displayInput);
      syncMoneyPair(displayInput, normalizeNumericValue(value));
    }
  };

  document.addEventListener('DOMContentLoaded', function () {
    bindAll(document);
  });
})();
