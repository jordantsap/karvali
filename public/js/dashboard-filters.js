/* Karvali dashboard filters: progressive enhancement, no page reload.
   Server still filters/scopes; this only swaps the list region. */
(function () {
  'use strict';
  var FORM = '[data-karvali-filter-form]';
  var timers = new WeakMap();
  var controllers = new WeakMap();
  var lastUrls = new WeakMap();

  function form() { return document.querySelector(FORM); }
  function wrapperOf(el) { return el ? el.closest('.content-wrapper') : null; }

  function buildUrl(f) {
    var url = new URL(f.action || window.location.href, window.location.href);
    url.search = '';
    new FormData(f).forEach(function (value, key) {
      if (String(value).trim() !== '') url.searchParams.set(key, value);
    });
    return url;
  }

  function syncForm(f, url) {
    var params = new URL(url, window.location.href).searchParams;
    Array.prototype.forEach.call(f.elements, function (el) {
      if (!el.name) return;
      if (el.type === 'checkbox' || el.type === 'radio') {
        el.checked = params.getAll(el.name).indexOf(el.value) !== -1;
      } else {
        el.value = params.get(el.name) || '';
      }
    });
    buildChips(f);
  }

  function fieldLabel(el) {
    var label = el.closest('label');
    var text = label ? label.childNodes[0].textContent.trim() : el.name;
    var value = el.tagName === 'SELECT' && el.selectedOptions.length
      ? el.selectedOptions[0].textContent.trim() : el.value;
    return text + ': ' + value;
  }

  function buildChips(f) {
    var box = f.querySelector('[data-filter-chips]');
    if (!box) return;
    box.innerHTML = '';
    Array.prototype.forEach.call(f.elements, function (el) {
      if (!el.name || ['sort', 'per_page', 'page'].indexOf(el.name) !== -1) return;
      if ((el.type === 'checkbox' || el.type === 'radio') && !el.checked) return;
      if (!String(el.value || '').trim()) return;
      var chip = document.createElement('button');
      chip.type = 'button';
      chip.className = 'btn btn-xs btn-info';
      chip.style.margin = '0 6px 6px 0';
      chip.textContent = fieldLabel(el) + ' ×';
      chip.setAttribute('aria-label', (f.dataset.filterRemoveLabel || 'Remove filter') + ': ' + fieldLabel(el));
      chip.addEventListener('click', function () {
        if (el.type === 'checkbox' || el.type === 'radio') el.checked = false; else el.value = '';
        buildChips(f);
        load(f, buildUrl(f), true);
      });
      box.appendChild(chip);
    });
  }

  function setLoading(f, on) {
    var el = f.querySelector('[data-filter-loading]');
    if (el) el.style.display = on ? '' : 'none';
    f.setAttribute('aria-busy', on ? 'true' : 'false');
  }

  function reinit(wrapper) {
    if (!wrapper) return;
    wrapper.setAttribute('data-filter-list-region', '');
    if (window.jQuery) {
      var $w = window.jQuery(wrapper);
      if (window.jQuery.fn.tooltip) $w.find('.karvali-menu-help,[data-toggle="tooltip"]').tooltip({ trigger: 'hover focus', container: 'body' });
      if (window.jQuery.fn.select2) $w.find('#amenities').select2({ placeholder: 'Select an option', multiple: true, closeOnSelect: false, allowClear: true });
    }
    if (window.Livewire && typeof window.Livewire.rescan === 'function') window.Livewire.rescan();
    if (window.Alpine && typeof window.Alpine.initTree === 'function') window.Alpine.initTree(wrapper);
    document.dispatchEvent(new CustomEvent('karvali:list-updated', { detail: { wrapper: wrapper } }));
  }

  function load(f, url, push) {
    url = new URL(url, window.location.href);
    lastUrls.set(f, url.href);
    var error = f.querySelector('[data-filter-error]');
    if (error) error.style.display = 'none';
    setLoading(f, true);
    if (controllers.has(f)) controllers.get(f).abort();
    var controller = ('AbortController' in window) ? new AbortController() : null;
    if (controller) controllers.set(f, controller);

    return fetch(url.href, {
      credentials: 'same-origin',
      headers: { 'Accept': 'text/html', 'X-Requested-With': 'XMLHttpRequest' },
      signal: controller ? controller.signal : undefined
    }).then(function (response) {
      if (!response.ok) throw new Error('HTTP ' + response.status);
      return response.text();
    }).then(function (html) {
      var doc = new DOMParser().parseFromString(html, 'text/html');
      var newWrapper = doc.querySelector('.content-wrapper');
      var newForm = doc.querySelector(FORM);
      var oldWrapper = wrapperOf(f);
      if (!newWrapper || !newForm || !oldWrapper) throw new Error('List region missing');

      var newCount = newForm.querySelector('[data-filter-count]');
      var countText = newCount ? newCount.textContent.trim() : '';
      var scrollX = window.scrollX, scrollY = window.scrollY;
      var active = document.activeElement;
      var activeName = active && f.contains(active) ? active.name : null;
      var caret = active && typeof active.selectionStart === 'number' ? active.selectionStart : null;

      var imported = document.importNode(newWrapper, true);
      var importedForm = imported.querySelector(FORM);
      importedForm.replaceWith(f); /* keep the live form: focus/caret/handlers survive */
      oldWrapper.replaceWith(imported);

      var count = f.querySelector('[data-filter-count]');
      if (count && countText) count.textContent = countText;
      var status = f.querySelector('[data-filter-status]');
      if (status) status.textContent = countText;
      buildChips(f);
      reinit(imported);
      window.scrollTo(scrollX, scrollY);
      if (activeName) {
        var target = f.elements[activeName];
        if (target && document.activeElement !== target) target.focus({ preventScroll: true });
        if (target && caret !== null && typeof target.setSelectionRange === 'function') {
          try { target.setSelectionRange(caret, caret); } catch (e) {}
        }
      }
      if (push) window.history.pushState({ karvaliFilter: true }, '', url.href);
      setLoading(f, false);
    }).catch(function (err) {
      setLoading(f, false);
      if (err && err.name === 'AbortError') return;
      if (error) error.style.display = '';
    });
  }

  function schedule(f) {
    clearTimeout(timers.get(f));
    timers.set(f, setTimeout(function () { load(f, buildUrl(f), true); }, 350));
  }

  document.addEventListener('submit', function (event) {
    var f = event.target.closest ? event.target.closest(FORM) : null;
    if (!f || !window.fetch) return; /* fallback: normal GET submit */
    event.preventDefault();
    load(f, buildUrl(f), true);
  });

  document.addEventListener('change', function (event) {
    var f = event.target.closest ? event.target.closest(FORM) : null;
    if (!f) return;
    buildChips(f);
    load(f, buildUrl(f), true);
  });

  document.addEventListener('input', function (event) {
    var f = event.target.closest ? event.target.closest(FORM) : null;
    if (!f) return;
    if (event.target.type === 'search' || event.target.type === 'text') {
      buildChips(f);
      schedule(f);
    }
  });

  document.addEventListener('click', function (event) {
    var f = form();
    if (!f) return;
    var clear = event.target.closest ? event.target.closest('[data-filter-clear]') : null;
    if (clear && f.contains(clear)) {
      event.preventDefault();
      Array.prototype.forEach.call(f.elements, function (el) {
        if (!el.name || el.name === 'per_page') return;
        if (el.type === 'checkbox' || el.type === 'radio') el.checked = false; else el.value = '';
      });
      buildChips(f);
      load(f, buildUrl(f), true);
      return;
    }
    var retry = event.target.closest ? event.target.closest('[data-filter-retry]') : null;
    if (retry && f.contains(retry)) {
      load(f, lastUrls.get(f) || buildUrl(f), false);
      return;
    }
    var link = event.target.closest ? event.target.closest('.pagination a, a[href*="page="]') : null;
    var wrapper = wrapperOf(f);
    if (link && wrapper && wrapper.contains(link) && link.href) {
      event.preventDefault();
      var url = new URL(link.href, window.location.href);
      syncForm(f, url);
      load(f, url, true);
    }
  });

  window.addEventListener('popstate', function () {
    var f = form();
    if (!f) return;
    syncForm(f, window.location.href);
    load(f, window.location.href, false);
  });

  document.addEventListener('karvali:filter-refresh', function () {
    var f = form();
    if (f) load(f, buildUrl(f), false);
  });

  document.addEventListener('DOMContentLoaded', function () {
    var f = form();
    if (f) { buildChips(f); reinit(wrapperOf(f)); }
  });
})();
