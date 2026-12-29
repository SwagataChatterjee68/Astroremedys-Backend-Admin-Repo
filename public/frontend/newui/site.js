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
  var cats = document.getElementById('arCats');
  if (!cats) return;
  var all = document.getElementById('arAllCats');
  all.addEventListener('click', function () {
    var open = cats.classList.toggle('ar-open');
    all.setAttribute('aria-expanded', open);
    all.textContent = open ? 'Show Less' : 'See All Categories';
  });
  function center(box) {
    var on = box.querySelector('.on');
    if (on) box.scrollLeft = on.offsetLeft - box.offsetLeft - (box.clientWidth - on.offsetWidth) / 2;
  }
  function slider(box) {
    var x = null, start = 0, moved = false;
    center(box);
    box.addEventListener('pointerdown', function (e) { moved = false; if (e.pointerType === 'mouse') { x = e.clientX; start = box.scrollLeft; } });
    window.addEventListener('pointermove', function (e) { if (x === null) return; if (Math.abs(e.clientX - x) > 4) { moved = true; box.scrollLeft = start - (e.clientX - x); } });
    window.addEventListener('pointerup', function () { x = null; });
    box.addEventListener('click', function (e) { if (moved) { e.preventDefault(); e.stopPropagation(); } }, true);
    box.addEventListener('dragstart', function (e) { e.preventDefault(); });
  }
  // The sub category bar is there only when the category has sub categories; it is drawn again with each category
  function subBar() {
    var tabs = document.getElementById('arTabs');
    if (!tabs) return;
    slider(tabs);
    document.querySelectorAll('.ar-arrows button').forEach(function (b) {
      b.addEventListener('click', function () { tabs.scrollBy({ left: b.dataset.dir * 180, behavior: 'smooth' }); });
    });
  }
  slider(cats);
  subBar();

  // Category, sub category, page and search: only the products change, the rest of the page stays.
  // If anything goes wrong the link simply opens as a normal page.
  var over = document.querySelector('.ar-over'), form = document.querySelector('.ar-search form');
  var seen = {}, asked = 0, shown = location.href.split('#')[0];
  if (!over || !form || !window.fetch || !window.DOMParser) return;

  function get(url) {
    if (!seen[url]) {
      seen[url] = fetch(url, { credentials: 'same-origin' }).then(function (r) {
        if (!r.ok || r.redirected) throw new Error('page');
        return r.text();
      });
      seen[url].catch(function () { delete seen[url]; });
      setTimeout(function () { delete seen[url]; }, 120000); // prices and stock must stay fresh
    }
    return seen[url];
  }
  function draw(html) {
    var page = new DOMParser().parseFromString(html, 'text/html');
    var parts = ['.ar-sub', '.ar-list'].map(function (s) { return [over.querySelector(s), page.querySelector('.ar-over ' + s)]; });
    var now = cats.querySelectorAll('li'), next = page.querySelectorAll('#arCats li');
    if (now.length !== next.length || parts.some(function (p) { return !p[0] || !p[1]; })) throw new Error('page');
    var inBar = parts[0][0].contains(document.activeElement);
    parts.forEach(function (p) { p[0].outerHTML = p[1].outerHTML; });
    next.forEach(function (li, i) {
      var on = li.classList.contains('on'), a = now[i].querySelector('a');
      now[i].classList.toggle('on', on);
      if (on) a.setAttribute('aria-current', 'true'); else a.removeAttribute('aria-current');
    });
    center(cats);
    subBar();
    form.elements.s.value = page.querySelector('.ar-search input[name=s]').getAttribute('value') || '';
    document.title = page.title;
    var tab = inBar && over.querySelector('.ar-tabs .on');
    if (tab) tab.focus({ preventScroll: true });
  }
  function show(url, back) {
    var mine = ++asked, list = over.querySelector('.ar-list');
    list.setAttribute('aria-busy', 'true');
    get(url).then(function (html) {
      if (mine !== asked) return; // something else was chosen meanwhile
      draw(html);
      shown = url;
      if (back) return;
      if (url !== location.href) history.pushState(null, '', url);
      // Chosen from further down the page: go back to the start of the products
      var top = over.querySelector('.ar-sub').getBoundingClientRect().top - (parseFloat(document.documentElement.style.scrollPaddingTop) || 0);
      if (top < 0) window.scrollBy(0, top);
    }).catch(function () { if (mine === asked) location.href = url; });
  }
  over.addEventListener('click', function (e) {
    var a = e.target.closest('a[href]');
    if (!a || e.defaultPrevented || e.button || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey || a.target) return;
    if (a.origin !== location.origin || a.pathname !== new URL(form.action).pathname) return;
    e.preventDefault();
    show(a.href);
  });
  form.addEventListener('submit', function (e) {
    e.preventDefault();
    show(form.action + '?' + new URLSearchParams(new FormData(form)));
  });
  window.addEventListener('popstate', function () {
    var url = location.href.split('#')[0];
    if (url !== shown) show(url, true);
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

/* Height of what stays at the top while scrolling, so nothing ends up behind it */
(function () {
  var bar = document.querySelector('.ar-topbar'), nav = document.querySelector('.ar-topnav'), root = document.documentElement;
  if (!bar || !nav) return;
  function measure() {
    var stuck = bar.offsetHeight + (getComputedStyle(nav).position === 'sticky' ? nav.offsetHeight : 0);
    root.style.setProperty('--bar', bar.offsetHeight + 'px');
    root.style.setProperty('--stuck', stuck + 'px');
    root.style.scrollPaddingTop = stuck + 'px';
  }
  window.addEventListener('resize', measure);
  window.addEventListener('load', measure);
  measure();
})();

/* Shop banner */
(function () {
  var box = document.getElementById('arStick');
  if (!box) return;

  // The strip takes the shape of the first uploaded picture; the space beside it shows the same picture blurred
  box.querySelectorAll('.ar-slide img').forEach(function (img, i) {
    function fit() {
      if (!img.naturalWidth) return;
      if (!i) box.style.setProperty('--ratio', img.naturalWidth / img.naturalHeight);
      img.parentNode.style.setProperty('--pic', 'url("' + img.src + '")');
      img.parentNode.classList.add('on'); // until then a plain light strip shows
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
