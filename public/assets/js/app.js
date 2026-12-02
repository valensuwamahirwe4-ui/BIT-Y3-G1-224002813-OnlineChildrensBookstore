// Progressive enhancement: the site works without this file (server-rendered fallback).
(function () {
  'use strict';
  document.documentElement.classList.add('js');

  // ---- Mobile menu ----
  var toggle = document.getElementById('navToggle');
  var nav = document.getElementById('mainNav');
  if (toggle && nav) {
    toggle.addEventListener('click', function () {
      var open = nav.classList.toggle('open');
      toggle.setAttribute('aria-expanded', String(open));
    });
  }

  // ---- Admin order status changes ----
  document.querySelectorAll('[data-order-status-form]').forEach(function (statusForm) {
    var statusSelect = statusForm.querySelector('[data-order-status-select]');
    if (!statusSelect) { return; }
    statusSelect.addEventListener('change', function () {
      if (statusSelect.value === statusSelect.dataset.currentStatus) { return; }
      if (statusSelect.value === 'cancelled'
          && !window.confirm('Cancel this order? Its reserved book stock will be restored.')) {
        statusSelect.value = statusSelect.dataset.currentStatus;
        return;
      }
      statusForm.submit();
    });
  });

  // ---- Confirm before destructive actions (server still enforces POST + CSRF) ----
  document.addEventListener('submit', function (e) {
    var form = e.target;
    var submitter = e.submitter;
    var message = submitter && submitter.matches && submitter.matches('[data-confirm]')
      ? submitter.getAttribute('data-confirm')
      : (form.matches && form.matches('form[data-confirm]') ? form.getAttribute('data-confirm') : null);
    if (message && !window.confirm(message)) {
      e.preventDefault();
    }
  });

  // ---- Client-side validation hints on registration (server is authoritative) ----
  var reg = document.getElementById('registerForm');
  if (reg) {
    reg.addEventListener('submit', function (e) {
      var msg = '';
      var email = reg.elements['email'].value.trim();
      var pw = reg.elements['password'].value;
      if (!/^[A-Za-z0-9._%+\-]+@gmail\.com$/i.test(email)) {
        msg = 'Use a Gmail address ending in @gmail.com.';
      } else if (pw.length < 8 || !/[A-Za-z]/.test(pw) || !/\d/.test(pw)) {
        msg = 'Password needs at least 8 characters with a letter and a digit.';
      } else if (pw !== reg.elements['password_confirm'].value) {
        msg = 'Passwords do not match.';
      }
      var box = document.getElementById('clientError');
      if (msg) { e.preventDefault(); box.textContent = msg; box.hidden = false; } else { box.hidden = true; }
    });
  }

  // ---- Cart totals preview (server-side validation remains authoritative) ----
  var cartQuantities = document.querySelectorAll('[data-cart-quantity]');
  if (cartQuantities.length) {
    var cartTotal = document.getElementById('cartTotal');
    var cartStatus = document.getElementById('cartPreviewStatus');

    function formatCartMoney(amount) {
      return Number(amount).toLocaleString('en-US', { maximumFractionDigits: 0 }) + ' RWF';
    }

    function updateCartPreview() {
      var total = 0;
      var invalid = false;
      cartQuantities.forEach(function (field) {
        var quantity = field.value === '' ? NaN : Number(field.value);
        var stock = Number(field.max);
        var subtotal = document.getElementById(field.dataset.subtotalTarget);
        if (!Number.isInteger(quantity) || quantity < 0 || quantity > stock) {
          invalid = true;
          subtotal.textContent = 'Check quantity';
          return;
        }
        var lineTotal = Number(field.dataset.price) * quantity;
        total += lineTotal;
        subtotal.textContent = formatCartMoney(lineTotal);
      });
      cartTotal.textContent = invalid ? 'Check quantities' : formatCartMoney(total);
      cartStatus.textContent = invalid
        ? 'Enter a whole-number quantity within the available stock.'
        : 'Totals are a preview. Select Update cart to save your changes.';
      cartStatus.className = invalid ? 'error' : 'muted';
    }

    cartQuantities.forEach(function (field) {
      field.addEventListener('input', updateCartPreview);
    });
  }

  // ---- Live search: debounce + AbortController + loading/success/error states ----
  var input = document.getElementById('searchInput');
  var results = document.getElementById('results');
  if (!input || !results) { return; }

  var form = document.getElementById('searchForm');
  var age = document.getElementById('ageSelect');
  var color = document.getElementById('colorSelect');
  var statusEl = document.getElementById('searchStatus');
  var emptyState = document.getElementById('noResults');
  var timer, controller;

  function setStatus(text, isError) {
    statusEl.textContent = text;
    statusEl.className = isError ? 'error' : 'muted';
  }

  function money(n) { return Number(n).toLocaleString('en-US', { maximumFractionDigits: 0 }) + ' RWF'; }

  function el(tag, cls, text) {
    var node = document.createElement(tag);
    if (cls) { node.className = cls; }
    if (text !== undefined) { node.textContent = text; } // textContent: never interprets HTML (XSS-safe)
    return node;
  }

  var ageColors = { '10-14': 'coral', '15-19': 'blue', '20-24': 'green', '25+': 'purple' };

  function card(b) {
    var detailUrl = results.dataset.detail + '&id=' + encodeURIComponent(b.id);
    var colorName = ageColors[b.age_group];
    var art = el('article', 'card book age-color-' + colorName);
    var cover = el('a', 'book-cover');
    cover.href = detailUrl;
    cover.tabIndex = -1;
    cover.setAttribute('aria-hidden', 'true');
    var image = el('img');
    image.src = b.cover_url;
    image.alt = 'Cover of ' + b.title;
    image.loading = 'lazy';
    cover.appendChild(image);
    art.appendChild(cover);
    var h2 = el('h2');
    var link = el('a', '', b.title); link.href = detailUrl; h2.appendChild(link);
    art.appendChild(h2);
    art.appendChild(el('p', 'muted', 'by ' + b.author));
    var p = el('p'); p.appendChild(el('span', 'badge', 'Ages ' + b.age_group + ' · ' + colorName)); art.appendChild(p);
    art.appendChild(el('p', 'price', money(b.price)));
    art.appendChild(el('p', b.stock > 0 ? 'ok' : 'error', b.stock > 0 ? b.stock + ' copies in stock' : 'Out of stock'));
    if (results.dataset.admin === '1') {
      var actions = el('div', 'row book-actions');
      var edit = el('a', 'btn small', 'Update');
      edit.href = results.dataset.edit + '&id=' + encodeURIComponent(b.id);
      actions.appendChild(edit);

      var remove = document.createElement('form');
      remove.method = 'post';
      remove.action = results.dataset.delete;
      remove.className = 'inline';
      remove.setAttribute('data-confirm', 'Delete "' + b.title + '"? This cannot be undone.');
      var csrf = el('input');
      csrf.type = 'hidden';
      csrf.name = 'csrf';
      csrf.value = results.dataset.csrf;
      var id = el('input');
      id.type = 'hidden';
      id.name = 'id';
      id.value = b.id;
      var button = el('button', 'btn small danger', 'Delete');
      button.type = 'submit';
      remove.appendChild(csrf);
      remove.appendChild(id);
      remove.appendChild(button);
      actions.appendChild(remove);
      art.appendChild(actions);
    } else {
      var more = el('a', 'btn small', 'Details');
      more.href = detailUrl;
      art.appendChild(more);
    }
    return art;
  }

  function render(books) {
    results.replaceChildren.apply(results, books.map(card));
  }

  async function run() {
    if (controller) { controller.abort(); }          // cancel the obsolete request
    controller = new AbortController();
    setStatus('Searching...', false);
    var params = new URLSearchParams({
      route: 'api-books', q: input.value.trim(), age_group: age.value, color: color.value
    });
    try {
      var res = await fetch(results.dataset.api + '?' + params.toString(), {
        headers: { Accept: 'application/json' }, signal: controller.signal
      });
      var body = await res.json();
      if (!res.ok) { throw new Error(body.message || 'Request failed'); }   // fetch does not reject on 4xx/5xx
      render(body.data);
      if (emptyState) { emptyState.hidden = body.data.length !== 0; }
      setStatus(body.meta.count === 0 ? 'No books match your search.' : body.meta.count + ' book(s) found', false);
    } catch (err) {
      if (err.name === 'AbortError') { return; }
      setStatus(err.message || 'Network error. Please try again.', true);
    }
  }

  function schedule() { clearTimeout(timer); timer = setTimeout(run, 300); }   // debounce 300 ms

  input.addEventListener('input', schedule);
  age.addEventListener('change', run);
  color.addEventListener('change', run);
  form.addEventListener('submit', function (e) { e.preventDefault(); run(); });
})();
