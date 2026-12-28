/* Cart drawer. The cart is only a list kept in this browser; price and stock always come from the checkout page. */
(function () {
  'use strict';
  var KEY = 'ar_cart', side = document.getElementById('arCart');
  if (!side) return;
  var list = side.querySelector('ul'), checkout = side.dataset.checkout, loggedIn = side.dataset.login === '1';
  var canQty = side.dataset.qty === '1', MAX = 10;
  function qtyOf(p) { return canQty ? Math.max(1, Math.min(MAX, parseInt(p.qty, 10) || 1)) : 1; }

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
    var total = items.reduce(function (n, p) { return n + qtyOf(p); }, 0);
    document.querySelectorAll('.ar-cart b').forEach(function (b) { b.textContent = total; b.hidden = !total; });
    list.textContent = '';
    if (!items.length) { list.append(el('li', '', 'Your cart is empty.')); return; }
    items.forEach(function (p) {
      var li = el('li'), img = el('img'), box = el('div'), row = el('div', 'ar-row');
      img.src = p.img; img.alt = '';
      img.onerror = function () { img.onerror = null; img.src = side.dataset.fallback; };
      var buy = el('a', 'ar-btn', 'Buy now');
      buy.href = checkout + '/' + encodeURIComponent(p.id) + (qtyOf(p) > 1 ? '?qty=' + qtyOf(p) : '');
      buy.addEventListener('click', function (e) { if (!loggedIn) { e.preventDefault(); login(); } });
      var del = el('button', 'ar-del', 'Remove'); del.type = 'button';
      del.addEventListener('click', function () { write(read().filter(function (x) { return x.id !== p.id; })); draw(); });
      if (canQty) {
        var step = el('div', 'ar-step');
        [['−', -1, 'Decrease quantity'], ['+', 1, 'Increase quantity']].forEach(function (s) {
          var b = el('button', '', s[0]); b.type = 'button'; b.setAttribute('aria-label', s[2]);
          b.addEventListener('click', function () { change(p.id, s[1]); });
          step.append(b);
        });
        step.insertBefore(el('span', '', qtyOf(p)), step.lastChild);
        row.append(step);
      }
      row.append(buy, del); box.append(el('p', '', p.name), el('strong', '', p.price), row); li.append(img, box); list.append(li);
    });
  }
  function change(id, by) {
    write(read().map(function (x) { if (x.id === id) x.qty = qtyOf({ qty: qtyOf(x) + by }); return x; }));
    draw();
  }
  function login() { side.close(); if (window.jQuery) window.jQuery('#loginSignUp').modal('show'); }
  function open() { draw(); if (!side.open) side.showModal(); }

  document.addEventListener('click', function (e) {
    var add = e.target.closest('[data-add]');
    if (add) {
      var d = add.dataset, items = read();
      var here = document.querySelector('[data-qty]:not(dialog)'), n = 'withQty' in d && here ? parseInt(here.textContent, 10) || 1 : 1;
      var same = items.filter(function (x) { return x.id === d.add; })[0];
      if (same) { same.qty = qtyOf({ qty: qtyOf(same) + n }); same.price = d.price; } else items.push({ id: d.add, name: d.name, price: d.price, img: d.img, qty: n });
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

/* Menu */
(function () {
  var burger = document.getElementById('arNav');
  if (!burger) return;
  document.addEventListener('click', function (e) {
    document.querySelectorAll('.ar-dd[open]').forEach(function (d) { if (!d.contains(e.target)) d.open = false; });
    if (!e.target.closest('.ar-topnav')) burger.open = false;
  });
  document.addEventListener('keydown', function (e) {
    if (e.key !== 'Escape') return;
    burger.open = false;
    document.querySelectorAll('.ar-dd[open]').forEach(function (d) { d.open = false; });
  });
})();

/* Shop: category list and sub category bar */
(function () {
  var cats = document.getElementById('arCats'), tabs = document.getElementById('arTabs');
  if (!cats) return; // the sub category bar (tabs) is there only when the category has sub categories
  var all = document.getElementById('arAllCats');
  all.addEventListener('click', function () {
    var open = cats.classList.toggle('ar-open');
    all.setAttribute('aria-expanded', open);
    all.textContent = open ? 'Show Less' : 'See All Categories';
  });
  document.querySelectorAll('.ar-arrows button').forEach(function (b) {
    b.addEventListener('click', function () { tabs.scrollBy({ left: b.dataset.dir * 180, behavior: 'smooth' }); });
  });
  [cats, tabs].filter(Boolean).forEach(function (box) {
    var on = box.querySelector('.on'), x = null, start = 0, moved = false;
    if (on) box.scrollLeft = on.offsetLeft - box.offsetLeft - (box.clientWidth - on.offsetWidth) / 2;
    box.addEventListener('pointerdown', function (e) { moved = false; if (e.pointerType === 'mouse') { x = e.clientX; start = box.scrollLeft; } });
    window.addEventListener('pointermove', function (e) { if (x === null) return; if (Math.abs(e.clientX - x) > 4) { moved = true; box.scrollLeft = start - (e.clientX - x); } });
    window.addEventListener('pointerup', function () { x = null; });
    box.addEventListener('click', function (e) { if (moved) { e.preventDefault(); e.stopPropagation(); } }, true);
    box.addEventListener('dragstart', function (e) { e.preventDefault(); });
  });
})();

/* Product page: quantity, benefits, long description, bar at the bottom */
(function () {
  var buyBox = document.getElementById('arBuy'), strip = document.getElementById('arStrip');
  if (!buyBox || !strip) return;
  var shown = document.querySelectorAll('[data-qty]:not(dialog)'), buy = document.querySelectorAll('[data-buy]'), base = buy[0].getAttribute('href'), qty = 1;
  document.querySelectorAll('[data-q]').forEach(function (b) {
    b.addEventListener('click', function () {
      qty = Math.max(1, Math.min(10, qty + Number(b.dataset.q)));
      shown.forEach(function (s) { s.textContent = qty; });
      buy.forEach(function (a) { a.setAttribute('href', base + (qty > 1 ? '?qty=' + qty : '')); });
    });
  });

  var chips = document.querySelectorAll('#arChips li'), now = 0;
  if (chips.length > 1 && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    setInterval(function () {
      chips.forEach(function (c) { c.classList.remove('off'); });
      chips[now].className = 'off';
      now = (now + 1) % chips.length;
      chips[now].className = 'on';
    }, 2500);
  }

  document.querySelectorAll('[data-long]').forEach(function (box) {
    if (box.scrollHeight < 230) return;
    var b = document.createElement('button');
    b.type = 'button'; b.className = 'ar-readmore'; b.textContent = 'Read more';
    box.classList.add('ar-short'); box.after(b);
    b.addEventListener('click', function () { b.textContent = box.classList.toggle('ar-short') ? 'Read more' : 'Read less'; });
  });

  function update() {
    var r = buyBox.getBoundingClientRect();
    strip.classList.toggle('show', r.bottom <= 0 || (window.innerWidth < 760 && r.top >= window.innerHeight));
  }
  window.addEventListener('scroll', update, { passive: true });
  window.addEventListener('resize', update);
  update();
})();

/* Shop banner: shrinks to a slim strip under the menu while scrolling */
(function () {
  var box = document.getElementById('arStick'), nav = document.querySelector('.ar-topnav');
  if (!box) return;
  var waiting = false;
  function draw() {
    waiting = false;
    var navH = nav ? nav.offsetHeight : 0, css = getComputedStyle(box);
    var most = box.offsetHeight - parseFloat(css.getPropertyValue('--bs'));
    box.style.setProperty('--nav', navH + 'px');
    box.style.setProperty('--p', Math.max(0, Math.min(most, navH - box.getBoundingClientRect().top)) + 'px');
  }
  function ask() { if (!waiting) { waiting = true; requestAnimationFrame(draw); } }
  window.addEventListener('scroll', ask, { passive: true });
  window.addEventListener('resize', ask);
  draw();

  // The strip takes the shape of the first uploaded picture; the space beside it shows the same picture blurred
  box.querySelectorAll('.ar-slide img').forEach(function (img, i) {
    function fit() {
      if (!img.naturalWidth) return;
      if (!i) box.style.setProperty('--ratio', img.naturalWidth / img.naturalHeight);
      img.parentNode.style.setProperty('--pic', 'url("' + img.src + '")');
      img.parentNode.classList.add('on'); // until then the built-in banner stays
      ask();
    }
    img.addEventListener('load', fit);
    fit();
  });

  // Several uploaded banners change by themselves; touching the banner stops that
  var strip = box.querySelector('.ar-banner');
  if (strip.querySelectorAll('.ar-slide').length < 2 || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
  var timer = setInterval(function () {
    var w = strip.clientWidth, next = Math.round(strip.scrollLeft / w) + 1;
    strip.scrollTo({ left: next * w < strip.scrollWidth - 1 ? next * w : 0, behavior: 'smooth' });
  }, 5000);
  ['pointerdown', 'wheel'].forEach(function (n) { strip.addEventListener(n, function () { clearInterval(timer); }, { passive: true }); });
})();
