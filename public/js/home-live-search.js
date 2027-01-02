/* Karvali homepage live search: type, see grouped results, click to open. */
(function () {
  'use strict';

  function init(form) {
    var input = form.querySelector('[data-live-search-input]');
    var box = form.querySelector('[data-live-search-results]');
    if (!input || !box || !window.fetch) return;

    var timer = null;
    var controller = null;
    var items = [];
    var activeIndex = -1;
    var sequence = 0;

    function close() {
      box.hidden = true;
      box.style.display = 'none';
      input.setAttribute('aria-expanded', 'false');
      input.removeAttribute('aria-activedescendant');
      activeIndex = -1;
    }

    function open() {
      box.hidden = false;
      box.style.display = '';
      input.setAttribute('aria-expanded', 'true');
    }

    function message(text) {
      items = [];
      activeIndex = -1;
      box.innerHTML = '';
      var div = document.createElement('div');
      div.className = 'karvali-live-search-message';
      div.textContent = text;
      box.appendChild(div);
      open();
    }

    function setActive(index) {
      activeIndex = index;
      items.forEach(function (item, i) {
        item.classList.toggle('active', i === index);
        item.setAttribute('aria-selected', i === index ? 'true' : 'false');
        if (i === index) {
          input.setAttribute('aria-activedescendant', item.id);
          item.scrollIntoView({ block: 'nearest' });
        }
      });
      if (index < 0) input.removeAttribute('aria-activedescendant');
    }

    function render(data) {
      items = [];
      activeIndex = -1;
      box.innerHTML = '';
      var groups = (data && data.groups) || [];
      if (!groups.length) {
        message(form.dataset.liveSearchNoResults || 'No results');
        return;
      }
      groups.forEach(function (group) {
        var heading = document.createElement('div');
        heading.className = 'karvali-live-search-heading';
        heading.textContent = group.label + ' (' + group.count + ')';
        box.appendChild(heading);
        (group.items || []).forEach(function (result) {
          var link = document.createElement('a');
          link.className = 'karvali-live-search-item';
          link.href = result.url;
          link.id = 'karvali-live-search-item-' + items.length;
          link.setAttribute('role', 'option');
          link.setAttribute('aria-selected', 'false');
          if (result.image) {
            var img = document.createElement('img');
            img.src = result.image;
            img.alt = '';
            img.loading = 'lazy';
            link.appendChild(img);
          }
          var text = document.createElement('span');
          var title = document.createElement('strong');
          title.textContent = result.title;
          text.appendChild(title);
          if (result.subtitle) {
            var subtitle = document.createElement('small');
            subtitle.textContent = result.subtitle;
            text.appendChild(subtitle);
          }
          link.appendChild(text);
          box.appendChild(link);
          items.push(link);
        });
      });
      open();
    }

    function search() {
      var term = input.value.trim();
      if (term.length < 2) {
        if (controller) controller.abort();
        close();
        return;
      }
      var current = ++sequence;
      if (controller) controller.abort();
      controller = ('AbortController' in window) ? new AbortController() : null;
      message(form.dataset.liveSearchLoading || 'Searching…');
      var url = new URL(form.dataset.liveSearchUrl, window.location.href);
      url.searchParams.set('query', term);
      fetch(url.href, {
        credentials: 'same-origin',
        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        signal: controller ? controller.signal : undefined
      }).then(function (response) {
        if (!response.ok) throw new Error('HTTP ' + response.status);
        return response.json();
      }).then(function (data) {
        if (current !== sequence || input.value.trim() !== term) return;
        render(data);
      }).catch(function (err) {
        if (err && err.name === 'AbortError') return;
        if (current === sequence) message(form.dataset.liveSearchError || 'Search failed');
      });
    }

    input.addEventListener('input', function () {
      clearTimeout(timer);
      timer = setTimeout(search, 300);
    });
    input.addEventListener('focus', function () {
      if (input.value.trim().length >= 2 && box.children.length) open();
    });
    input.addEventListener('keydown', function (event) {
      if (event.key === 'Escape') {
        close();
        return;
      }
      if (!items.length || box.hidden) return;
      if (event.key === 'ArrowDown') {
        event.preventDefault();
        setActive(Math.min(activeIndex + 1, items.length - 1));
      } else if (event.key === 'ArrowUp') {
        event.preventDefault();
        setActive(Math.max(activeIndex - 1, 0));
      } else if (event.key === 'Enter' && activeIndex >= 0) {
        event.preventDefault();
        window.location.href = items[activeIndex].href;
      }
    });
    document.addEventListener('click', function (event) {
      if (!form.contains(event.target)) close();
    });
  }

  document.querySelectorAll('[data-live-search]').forEach(init);
})();
