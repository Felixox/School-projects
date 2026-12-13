(() => {
  'use strict';
  const $ = (s, r = document) => r.querySelector(s);
  const esc = s => String(s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
  const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* ---------- Sidebar ---------- */
  const burger = $('#burger'), side = $('#sidebar'), scrim = $('#scrim');
  function setSide(open) {
    side.classList.toggle('open', open); burger.classList.toggle('open', open);
    scrim.classList.toggle('show', open);
    burger.setAttribute('aria-expanded', open); side.setAttribute('aria-hidden', !open);
    burger.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
  }
  burger.addEventListener('click', () => { setCart(false); setSide(!side.classList.contains('open')); });
  scrim.addEventListener('click', () => { setSide(false); setCart(false); });
  side.addEventListener('click', e => { if (e.target.closest('a')) setSide(false); });
  addEventListener('keydown', e => { if (e.key === 'Escape') { setSide(false); setCart(false); closeDeliver(); } });

  // Highlight the sidebar link for the section you are viewing
  const secLinks = [...side.querySelectorAll('nav a[href^="#"]:not(.btn)')];
  if ('IntersectionObserver' in window) {
    const io = new IntersectionObserver(es => es.forEach(e => { if (e.isIntersecting) secLinks.forEach(a => a.classList.toggle('active', a.getAttribute('href') === '#' + e.target.id)); }), { rootMargin: '-40% 0px -55% 0px' });
    secLinks.forEach(a => { const t = document.querySelector(a.getAttribute('href')); if (t) io.observe(t); });
  }

  /* ---------- 3D background (Three.js, with canvas fallback) ---------- */
  const canvas = $('#bg');
  const mouse = { x: 0, y: 0 };
  addEventListener('pointermove', e => { mouse.x = e.clientX / innerWidth - .5; mouse.y = e.clientY / innerHeight - .5; });

  function startThree() {
    const renderer = new THREE.WebGLRenderer({ canvas, antialias: true, alpha: true });
    renderer.setPixelRatio(Math.min(devicePixelRatio, 2));
    const scene = new THREE.Scene();
    const cam = new THREE.PerspectiveCamera(60, 1, .1, 100); cam.position.z = 14;
    scene.add(new THREE.AmbientLight(0xffffff, .75));
    const sun = new THREE.DirectionalLight(0xffffff, .9); sun.position.set(4, 8, 10); scene.add(sun);
    const rim = new THREE.PointLight(0x8a7dff, .8, 60); rim.position.set(-10, -6, 8); scene.add(rim);

    // Donuts: dough ring + flattened frosting ring + sprinkles
    const dough = new THREE.MeshStandardMaterial({ color: 0xd9a05b, roughness: .8 });
    const iceMats = [0xff6fa8, 0x6b3a22, 0xfff0dc, 0x7ee8c6, 0xb59bff, 0xffd166].map(c => new THREE.MeshStandardMaterial({ color: c, roughness: .35, metalness: .05 }));
    const bodyGeo = new THREE.TorusGeometry(1, .45, 16, 36), iceGeo = new THREE.TorusGeometry(1, .47, 16, 36);
    const sprGeo = new THREE.BoxGeometry(.05, .05, .2), sprMat = new THREE.MeshStandardMaterial({ color: 0xffffff, roughness: .5 });
    const sprCols = [0xff3d81, 0x6ee7ff, 0xffd166, 0xffffff, 0x7dffb3].map(c => new THREE.Color(c));
    const group = new THREE.Group(); scene.add(group);
    const donuts = [], dummy = new THREE.Object3D();
    for (let i = 0; i < 20; i++) {
      const d = new THREE.Group();
      d.add(new THREE.Mesh(bodyGeo, dough));
      const ice = new THREE.Mesh(iceGeo, iceMats[i % iceMats.length]); ice.scale.set(1.01, 1.01, .6); ice.position.z = .13; d.add(ice);
      if (i % 6 !== 2) {                       // every sixth donut stays plain-glazed
        const sp = new THREE.InstancedMesh(sprGeo, sprMat, 16);
        for (let k = 0; k < 16; k++) {
          const ang = Math.random() * 6.283, rr = 1 + (Math.random() - .5) * .55, off = (rr - 1) / .47;
          dummy.position.set(Math.cos(ang) * rr, Math.sin(ang) * rr, .15 + .282 * Math.sqrt(Math.max(0, 1 - off * off)));
          dummy.rotation.set(Math.random(), Math.random(), Math.random() * 3);
          dummy.updateMatrix(); sp.setMatrixAt(k, dummy.matrix); sp.setColorAt(k, sprCols[k % sprCols.length]);
        }
        d.add(sp);
      }
      d.position.set((Math.random() - .5) * 30, (Math.random() - .5) * 19, (Math.random() - .5) * 12 - 3);
      d.scale.setScalar(.6 + Math.random() * 1.1);
      d.rotation.set(Math.random() * 3, Math.random() * 3, 0);
      d.userData = { rx: (Math.random() - .5) * .012, ry: (Math.random() - .5) * .012, f: Math.random() * 6 };
      group.add(d); donuts.push(d);
    }

    function resize() { renderer.setSize(innerWidth, innerHeight, false); cam.aspect = innerWidth / innerHeight; cam.updateProjectionMatrix(); }
    addEventListener('resize', resize); resize();

    let t = 0, run = true;
    document.addEventListener('visibilitychange', () => { run = !document.hidden; if (run) loop(); });
    function loop() {
      if (!run) return;
      t += .01;
      donuts.forEach(d => { d.rotation.x += d.userData.rx; d.rotation.y += d.userData.ry; d.position.y += Math.sin(t + d.userData.f) * .004; });
      group.rotation.y += (mouse.x * .6 - group.rotation.y) * .03;
      group.rotation.x += (mouse.y * .4 - group.rotation.x) * .03;
      cam.position.z = 14 - Math.min(scrollY / 400, 4);
      renderer.render(scene, cam);
      if (!reduced) requestAnimationFrame(loop);
    }
    loop();
    if (reduced) addEventListener('scroll', () => renderer.render(scene, cam), { passive: true });
  }

  // Fallback without WebGL: flat drifting donuts on a 2D canvas
  function startFallback() {
    const c = canvas.getContext('2d'); let w, h;
    const cols = ['#ff6fa8', '#6b3a22', '#fff0dc', '#7ee8c6', '#b59bff', '#ffd166'];
    const P = Array.from({ length: 26 }, (_, i) => ({ x: Math.random() * 2 - 1, y: Math.random() * 2 - 1, z: Math.random() * 2 - 1, col: cols[i % cols.length], s: .6 + Math.random() }));
    function resize() { w = canvas.width = innerWidth; h = canvas.height = innerHeight; }
    addEventListener('resize', resize); resize();
    let a = 0;
    (function draw() {
      c.clearRect(0, 0, w, h); a += .003;
      const ca = Math.cos(a), sa = Math.sin(a);
      for (const p of P) {
        const x = p.x * ca - p.z * sa, z = p.x * sa + p.z * ca + 2.2, k = 1.2 / z, X = w / 2 + x * k * w * .45, Y = h / 2 + p.y * k * h * .45, R = 30 * k * p.s;
        c.fillStyle = '#d9a05b'; c.beginPath(); c.arc(X, Y, R, 0, 7); c.arc(X, Y, R * .34, 0, 7); c.fill('evenodd');
        c.fillStyle = p.col; c.beginPath(); c.arc(X, Y, R * .88, 0, 7); c.arc(X, Y, R * .4, 0, 7); c.fill('evenodd');
      }
      if (!reduced) requestAnimationFrame(draw);
    })();
  }

  function initBg() {
    try { if (window.THREE) return startThree(); } catch (e) { console.warn('3D disabled:', e); }
    try { startFallback(); } catch (e) { console.warn('Background disabled:', e); }
  }

  /* ---------- Menu ---------- */
  const grid = $('#menuGrid'), tabs = $('#tabs');
  let items = [], cat = 'All';
  function dishCard(i) {
    const img = i.image ? `<img src="assets/img/${encodeURIComponent(i.image)}" alt="${esc(i.name)}" loading="lazy">` : '';
    return `<article class="dish"><div class="pic">${img}<span class="ph" aria-hidden="true">${esc(i.emoji || '🍽️')}</span></div>
      <div class="info"><h3>${esc(i.name)}</h3><p>${esc(i.description || '')}</p><span class="price">KES ${Number(i.price).toLocaleString()}</span>
      <button type="button" class="add" data-name="${esc(i.name)}">Add to order</button></div></article>`;
  }
  function renderMenu() {
    grid.innerHTML = items.filter(i => cat === 'All' || i.category === cat).map(dishCard).join('');
    tabs.querySelectorAll('button').forEach(b => b.classList.toggle('on', b.dataset.c === cat));
  }
  // If a photo is missing, hide it and the emoji tile shows instead.
  grid.addEventListener('error', e => { if (e.target.tagName === 'IMG') e.target.remove(); }, true);

  function renderGallery(g) {
    const box = $('#gallery');
    if (!g.length) { box.hidden = true; return; }
    box.innerHTML = '<h3>From our kitchen</h3><div class="gal">' + g.map(x =>
      `<figure><img src="assets/img/${encodeURIComponent(x.file)}" alt="${esc(x.label)}" loading="lazy"><figcaption>${esc(x.label)}</figcaption></figure>`).join('') + '</div>';
    box.hidden = false;
  }
  tabs.addEventListener('click', e => { const b = e.target.closest('button'); if (b) { cat = b.dataset.c; renderMenu(); } });
  function showMenu(list, gal) {
    items = list;
    tabs.innerHTML = ['All', ...new Set(items.map(i => i.category))].map(c => `<button type="button" data-c="${esc(c)}">${esc(c)}</button>`).join('');
    if (cat !== 'All' && !items.some(i => i.category === cat)) cat = 'All';
    renderMenu(); renderCart(); renderGallery(gal || []);
  }
  async function getJSON(url, ms) {
    const ctl = new AbortController(), t = setTimeout(() => ctl.abort(), ms);
    try { const r = await fetch(url + (url.includes('?') ? '&' : '?') + 'v=' + Date.now(), { signal: ctl.signal, cache: 'no-store' }); if (!r.ok) throw new Error(url + ' ' + r.status); return await r.json(); }
    finally { clearTimeout(t); }
  }
  async function loadMenu() {
    let shown = false;
    try { showMenu(await getJSON('assets/dishes.json', 4000)); shown = true; }   // instant, no database needed
    catch (e) { console.warn('dishes.json not loaded:', e); }
    try { const d = await getJSON('api/menu.php', 8000); if (!d.ok) throw new Error(d.error); showMenu(d.items, d.gallery); }   // adds photos + live data
    catch (e) { console.warn('Live menu unavailable:', e); if (!shown) grid.innerHTML = '<p class="muted">The menu could not load. Open the site at http://localhost/nerve/ with Apache running, then refresh.</p>'; }
  }

  /* ---------- Basket & orders ---------- */
  const cartEl = $('#cart'), cartBtn = $('#cartBtn'), cartCount = $('#cartCount'), cartList = $('#cartList');
  const cartTotal = $('#cartTotal'), orderForm = $('#orderForm'), orderStatus = $('#orderStatus'), orderBtn = $('#orderBtn');
  let cart = {};
  try { cart = JSON.parse(localStorage.getItem('nerve_cart') || '{}') || {}; } catch (e) { cart = {}; }
  const saveCart = () => { try { localStorage.setItem('nerve_cart', JSON.stringify(cart)); } catch (e) {} };
  const priceOf = n => (items.find(i => i.name === n) || {}).price || 0;

  function setCart(open) {
    cartEl.classList.toggle('open', open); cartBtn.setAttribute('aria-expanded', open);
    cartEl.setAttribute('aria-hidden', !open);
    if (open) setSide(false);
    scrim.classList.toggle('show', open || side.classList.contains('open'));
  }
  function renderCart() {
    const names = Object.keys(cart).filter(n => cart[n] > 0 && items.some(i => i.name === n));
    let total = 0, count = 0;
    cartList.innerHTML = names.length ? names.map(n => {
      const q = cart[n], p = priceOf(n); total += q * p; count += q;
      return `<li><div><b>${esc(n)}</b><small>KES ${p.toLocaleString()} each</small></div><div class="qty">
        <button type="button" data-a="dec" data-n="${esc(n)}" aria-label="Remove one ${esc(n)}">−</button><span>${q}</span>
        <button type="button" data-a="inc" data-n="${esc(n)}" aria-label="Add one ${esc(n)}">+</button></div></li>`;
    }).join('') : '<li class="empty">Your order is empty. Add dishes from the menu.</li>';
    cartTotal.textContent = 'KES ' + total.toLocaleString(); cartCount.textContent = count; orderBtn.disabled = !count;
  }
  cartBtn.addEventListener('click', () => setCart(!cartEl.classList.contains('open')));
  grid.addEventListener('click', e => {
    const b = e.target.closest('.add'); if (!b) return;
    cart[b.dataset.name] = (cart[b.dataset.name] || 0) + 1; saveCart(); renderCart();
    b.classList.add('added'); b.textContent = 'Added ✓'; setTimeout(() => { b.classList.remove('added'); b.textContent = 'Add to order'; }, 900);
    cartBtn.classList.remove('bump'); void cartBtn.offsetWidth; cartBtn.classList.add('bump');
  });
  cartList.addEventListener('click', e => {
    const b = e.target.closest('button'); if (!b) return;
    const n = b.dataset.n; cart[n] = Math.max(0, (cart[n] || 0) + (b.dataset.a === 'inc' ? 1 : -1));
    if (!cart[n]) delete cart[n]; saveCart(); renderCart();
  });

  const deliver = $('#deliver');
  function closeDeliver() { deliver.hidden = true; deliver.classList.remove('play'); }
  $('#dClose').addEventListener('click', closeDeliver);
  function playDelivered(id) {
    const conf = $('#confetti'); const cols = ['#ff3d81', '#6ee7ff', '#8a7dff', '#7dffb3', '#ffd166'];
    conf.innerHTML = Array.from({ length: 36 }, () => `<i style="--x:${Math.random() * 100}%;--d:${(3.7 + Math.random() * 1.2).toFixed(2)}s;--c:${cols[Math.floor(Math.random() * cols.length)]}"></i>`).join('');
    $('#dSub').textContent = `Order #${id} is confirmed. Thank you for choosing Haven's Kitchen!`;
    deliver.classList.remove('play'); deliver.hidden = false; void deliver.offsetWidth; deliver.classList.add('play');
    $('#dClose').focus({ preventScroll: true });
  }

  orderForm.addEventListener('submit', async e => {
    e.preventDefault();
    orderForm.querySelectorAll('[data-err]').forEach(s => s.textContent = '');
    orderStatus.className = 'status'; orderStatus.textContent = '';
    orderBtn.disabled = true; orderBtn.textContent = 'Placing order…';
    try {
      const body = Object.fromEntries(new FormData(orderForm));
      body.items = Object.entries(cart).map(([name, qty]) => ({ name, qty }));
      const r = await fetch('api/order.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) });
      const d = await r.json();
      if (d.ok) { cart = {}; saveCart(); renderCart(); orderForm.reset(); setCart(false); playDelivered(d.id); }
      else if (d.errors) { Object.entries(d.errors).forEach(([k, v]) => { const s = orderForm.querySelector(`[data-err="${k}"]`); if (s) s.textContent = v; }); orderStatus.classList.add('bad'); orderStatus.textContent = 'Fix the highlighted fields.'; }
      else throw new Error(d.error);
    } catch (err) { orderStatus.classList.add('bad'); orderStatus.textContent = 'Could not place the order. Make sure Apache and MySQL are running.'; }
    finally { orderBtn.textContent = 'Place order'; renderCart(); }
  });
  renderCart();

  /* ---------- Booking form ---------- */
  const form = $('#bookForm'), status = $('#status'), btn = $('#sendBtn');
  form.event_date.min = new Date().toISOString().slice(0, 10);
  form.addEventListener('submit', async e => {
    e.preventDefault();
    form.querySelectorAll('[data-err]').forEach(s => s.textContent = '');
    status.className = 'status wide'; status.textContent = '';
    btn.disabled = true; btn.textContent = 'Sending…';
    try {
      const r = await fetch('api/book.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(Object.fromEntries(new FormData(form))) });
      const d = await r.json();
      if (d.ok) { status.classList.add('ok'); status.textContent = `Request #${d.id} received. We'll reply within one working day.`; form.reset(); }
      else if (d.errors) { Object.entries(d.errors).forEach(([k, v]) => { const s = form.querySelector(`[data-err="${k}"]`); if (s) s.textContent = v; }); status.classList.add('bad'); status.textContent = 'Fix the highlighted fields.'; }
      else throw new Error(d.error);
    } catch (err) { status.classList.add('bad'); status.textContent = 'Could not send. Check your connection and try again.'; }
    finally { btn.disabled = false; btn.textContent = 'Send request'; }
  });

  $('#yr').textContent = new Date().getFullYear();
  initBg(); loadMenu();
  addEventListener('load', () => { if (!window.THREE && !canvas.dataset.ready) { canvas.dataset.ready = 1; } });
})();
