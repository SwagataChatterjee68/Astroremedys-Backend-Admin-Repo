/* Cart drawer. The cart is only a list kept in this browser; price and stock always come from the checkout page. */
(function () {
  'use strict';
  var KEY = 'ar_cart', side = document.getElementById('arCart');
  if (!side) return;
  var list = side.querySelector('ul'), checkout = side.dataset.checkout, loggedIn = side.dataset.login === '1';

  function read() {
    try { var v = JSON.parse(localStorage.getItem(KEY)); return Array.isArray(v) ? v : []; } catch (e) { return []; }
  }
  function write(items) { try { localStorage.setItem(KEY, JSON.stringify(items)); } catch (e) {} }
  function el(tag, cls, text) {
    var e = document.createElement(tag);
    if (cls) e.className = cls;
    if (text != null) e.textContent = text;
    return e;
  }
  function draw() {
    var items = read();
    document.querySelectorAll('.ar-cart b').forEach(function (b) { b.textContent = items.length; b.hidden = !items.length; });
    list.textContent = '';
    if (!items.length) { list.append(el('li', '', 'Your cart is empty.')); return; }
    items.forEach(function (p) {
      var li = el('li'), img = el('img'), box = el('div'), row = el('div', 'ar-row');
      img.src = p.img; img.alt = '';
      img.onerror = function () { img.onerror = null; img.src = side.dataset.fallback; };
      var buy = el('a', 'ar-btn', 'Buy now');
      buy.href = checkout + '/' + encodeURIComponent(p.id);
      buy.addEventListener('click', function (e) { if (!loggedIn) { e.preventDefault(); login(); } });
      var del = el('button', 'ar-del', 'Remove'); del.type = 'button';
      del.addEventListener('click', function () { write(read().filter(function (x) { return x.id !== p.id; })); draw(); });
      row.append(buy, del); box.append(el('p', '', p.name), el('strong', '', p.price), row); li.append(img, box); list.append(li);
    });
  }
  function login() { side.close(); if (window.jQuery) window.jQuery('#loginSignUp').modal('show'); }
  function open() { draw(); if (!side.open) side.showModal(); }

  document.addEventListener('click', function (e) {
    var add = e.target.closest('[data-add]');
    if (add) {
      var d = add.dataset, items = read();
      if (!items.some(function (x) { return x.id === d.add; })) items.push({ id: d.add, name: d.name, price: d.price, img: d.img });
      write(items); open(); return;
    }
    if (e.target.closest('.ar-cart')) { e.preventDefault(); open(); return; }
    if (e.target === side || e.target.closest('.ar-x')) side.close();
    var need = e.target.closest('[data-need-login]');
    if (need && !loggedIn) { e.preventDefault(); login(); }
  });
  window.addEventListener('storage', draw);
  window.addEventListener('pageshow', draw);
  draw();
})();

/* Product page photos */
(function () {
  var main = document.getElementById('arMain');
  if (!main) return;
  document.querySelectorAll('.ar-thumbs button').forEach(function (b, _, all) {
    b.addEventListener('click', function () {
      main.src = b.querySelector('img').src;
      all.forEach(function (x) { x.setAttribute('aria-pressed', x === b); });
    });
  });
})();

/* Today's Panchang: loaded after the page so a slow service never holds up the home page */
(function () {
  var box = document.getElementById('arPanchang');
  if (!box) return;
  function off() { box.querySelector('.ar-pan-data').hidden = true; box.querySelector('.ar-pan-off').hidden = false; }
  fetch(box.dataset.url, { headers: { Accept: 'application/json' } })
    .then(function (r) { if (!r.ok) throw 0; return r.json(); })
    .then(function (d) {
      box.querySelectorAll('[data-k]').forEach(function (n) { n.textContent = d[n.dataset.k] || '–'; });
    }).catch(off);
})();
