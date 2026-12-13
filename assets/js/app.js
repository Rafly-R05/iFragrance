(function(){
  const $ = (s, r=document) => r.querySelector(s), $$ = (s, r=document) => [...r.querySelectorAll(s)];
  const base = $('meta[name=base]').content.replace(/\/$/, ''), csrf = $('meta[name=csrf]').content;
  const rp = n => 'Rp ' + Math.round(n).toLocaleString('id-ID');
  function toast(msg, type='') { const box=$('#toasts'); if(!box) return; const t = document.createElement('div'); t.className = 'toast ' + type; t.textContent = msg; box.append(t); setTimeout(() => t.remove(), 3500); }
  setTimeout(() => $$('#toasts .toast').forEach(t => t.remove()), 4500);
  async function requestJson(url, options) {
    try {
      const response = await fetch(url, options);
      let data; try { data = await response.json(); } catch (_) { return {ok:false,error:'Respons server tidak dapat dibaca. Muat ulang halaman.'}; }
      if (!response.ok && !data.error) data.error = 'Permintaan gagal (' + response.status + '). Coba lagi.';
      return data;
    } catch (_) { return {ok:false,error:'Koneksi terputus. Periksa jaringan lalu coba lagi.'}; }
  }
  async function api(action, data={}) {
    const fd = new FormData(); fd.append('action', action); Object.entries(data).forEach(([k,v]) => fd.append(k, v));
    return requestJson(base + '/api/cart.php', {method:'POST', body:fd, headers:{'X-CSRF': csrf}});
  }
  // Mobile menu + header shadow
  const top = $('#top'), burger = $('.burger');
  if (burger) burger.addEventListener('click', () => { const o = top.classList.toggle('open'); burger.setAttribute('aria-expanded', o); });
  if (top) { const f = () => top.classList.toggle('scrolled', scrollY > 8); f(); addEventListener('scroll', f, {passive:true}); }
  // Add to bag
  $$('[data-add]').forEach(b => b.addEventListener('click', async () => {
    const qty = !b.closest('.pc') && $('#pqty') ? +$('#pqty').textContent : 1;
    b.disabled = true;
    const j = await api('add', {product_id: b.dataset.add, qty});
    b.disabled = false;
    if (j.login) { location.href = base + '/auth.php'; return; }
    if (j.ok) { $$('[data-bag-count]').forEach(el => el.textContent=j.count); const c = $('#bagCount'); c.textContent = j.count; c.classList.remove('pop'); void c.offsetWidth; c.classList.add('pop'); toast('Ditambahkan ke bag'); } else toast(j.error || 'Gagal menambah', 'error');
  }));
  // Wishlist
  $$('[data-wish]').forEach(b => b.addEventListener('click', async e => {
    e.preventDefault(); const id = b.dataset.wish, fd = new FormData(); fd.append('product_id', id);
    const j = await requestJson(base + '/api/wishlist.php', {method:'POST', body:fd, headers:{'X-CSRF': csrf}});
    if (j.login) { location.href = base + '/auth.php'; return; }
    if (!j.ok) { toast(j.error || 'Gagal', 'error'); return; }
    $$('[data-wish="' + id + '"]').forEach(x => x.classList.toggle('on', j.on));
    $$('[data-wish-count]').forEach(el => el.textContent=j.count); const c = $('#wishCount'); if (c) { c.textContent = j.count; c.classList.remove('pop'); void c.offsetWidth; c.classList.add('pop'); }
    toast(j.on ? 'Disimpan ke wishlist' : 'Dihapus dari wishlist');
    if (!j.on && location.pathname.endsWith('wishlist.php')) { const card = b.closest('.pc'); if (card) card.remove(); }
  }));
  // Product qty stepper
  $$('button[data-step]').forEach(b => b.addEventListener('click', () => {
    const el = $('#pqty'), max = Math.min(99, +el.dataset.max || 99); el.textContent = Math.min(max, Math.max(1, +el.textContent + +b.dataset.step));
  }));
  // Cart page
  $$('.line[data-id]').forEach(line => {
    const id = line.dataset.id, qtyEl = $('.q', line);
    $$('[data-q]', line).forEach(b => b.addEventListener('click', async () => {
      const j = await api('update', {item_id: id, qty: +qtyEl.textContent + +b.dataset.q});
      if (j.ok) location.reload(); else toast(j.error || 'Gagal', 'error');
    }));
    const rm = $('[data-remove]', line);
    if (rm) rm.addEventListener('click', async () => { const j = await api('remove', {item_id: id}); if (j.ok) location.reload(); else toast(j.error || 'Muat ulang halaman.', 'error'); });
  });
  // Price filter label
  const pr = $('#priceRange'); if (pr) { const l = $('#priceLabel'), f = pr.form; const maxInput = () => { let h=$('#priceMaxValue',f); if(!h){h=document.createElement('input');h.type='hidden';h.name='max';h.id='priceMaxValue';f.append(h);} h.value=pr.value; }; const u = () => {const isAll=+pr.value===+pr.max;l.textContent=isAll?'Semua harga':'Maks. '+rp(pr.value);}; pr.addEventListener('input', () => {maxInput();u();}); if(pr.dataset.active==='1') maxInput(); u(); }
  $$('.filter input[type=checkbox], .filter select').forEach(i => i.addEventListener('change', () => i.form.submit()));
  // Checkout: update total when shipping method changes
  const sh = $$('input[name=shipping_method]');
  if (sh.length) { const sub = +$('#sum').dataset.sub, free = +$('#sum').dataset.free, disc = +($('#sum').dataset.discount || 0); const upd = () => {
      const m = $('input[name=shipping_method]:checked'); let c = +m.dataset.cost; if (m.value === 'regular' && sub >= free) c = 0;
      $('#shipCost').textContent = c ? rp(c) : 'Free'; $('#grand').textContent = rp(Math.max(0, sub - disc + c)); }; sh.forEach(i => i.addEventListener('change', upd)); upd(); }
  // Star rating inputs
  $$('.stars-input').forEach(w => { const inp = $('input', w), bs = $$('button', w);
    const paint = n => bs.forEach((x, j) => x.style.opacity = j < n ? 1 : .28);
    bs.forEach((b, i) => { b.addEventListener('click', () => { inp.value = i + 1; paint(i + 1); }); b.addEventListener('mouseenter', () => paint(i + 1)); });
    w.addEventListener('mouseleave', () => paint(+inp.value)); paint(0); });
  // Saran pencarian cepat
  $$('.search').forEach(function(form){
    const inp = $('input[name=q]', form); if (!inp) return;
    const B = base.replace(/\/$/, ''), esc = s => String(s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    const box = document.createElement('div'); box.className = 'sugg'; box.hidden = true; form.appendChild(box);
    let timer, idx = -1, ctl;
    function render(list, q) {
      idx = -1;
      if (!list.length) { box.innerHTML = '<div class="sg-empty">Tidak ada hasil untuk “' + esc(q) + '”</div>'; box.hidden = false; return; }
      box.innerHTML = list.map(p => '<a class="sg" href="' + esc(p.url) + '"><span class="sg-pic">' + (p.img ? '<img src="' + esc(p.img) + '" alt="">' : '<span class="bottle sm" style="--c:' + esc(p.color) + '"><i></i><b></b></span>') + '</span><span class="sg-t"><b>' + esc(p.name) + '</b><small>' + esc(p.brand) + (p.family ? ' · ' + esc(p.family) : '') + '</small></span><em>' + (p.soldout ? 'Habis' : esc(p.price)) + '</em></a>').join('')
        + '<a class="sg-all" href="' + B + '/shop.php?q=' + encodeURIComponent(q) + '">Lihat semua hasil untuk “' + esc(q) + '”</a>';
      box.hidden = false;
    }
    async function run() {
      const q = inp.value.trim(); if (q.length < 2) { box.hidden = true; return; }
      if (ctl) ctl.abort(); ctl = new AbortController();
      try { render(await (await fetch(B + '/api/search.php?q=' + encodeURIComponent(q), {signal: ctl.signal})).json(), q); } catch (e) {}
    }
    inp.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(run, 180); });
    inp.addEventListener('keydown', e => {
      const els = $$('.sg', box);
      if ((e.key === 'ArrowDown' || e.key === 'ArrowUp') && els.length) { e.preventDefault(); idx = (idx + (e.key === 'ArrowDown' ? 1 : -1) + els.length) % els.length; els.forEach((x, i) => x.classList.toggle('on', i === idx)); }
      else if (e.key === 'Enter' && idx >= 0) { e.preventDefault(); location.href = els[idx].href; }
      else if (e.key === 'Escape') box.hidden = true;
    });
    inp.addEventListener('focus', () => { if (box.innerHTML && inp.value.trim().length >= 2) box.hidden = false; });
    document.addEventListener('click', e => { if (!form.contains(e.target)) box.hidden = true; });
  });
  // Terakhir dilihat (disimpan di browser, tanpa database)
  (function(){
    const KEY = 'ifr_recent:'+base, cur = $('[data-recent]'), wrap = $('#recentWrap'), box = $('#recent');
    const esc = s => String(s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    let list = []; try { list = JSON.parse(localStorage.getItem(KEY) || '[]'); } catch (e) {}
    if (!Array.isArray(list)) list=[];
    let curId = 0;
    if (cur) { try { const p = JSON.parse(cur.dataset.recent); curId = p.id; list = [p].concat(list.filter(x => x.id !== p.id)).slice(0, 8); localStorage.setItem(KEY, JSON.stringify(list)); } catch (e) {} }
    if (!wrap || !box) return;
    const show = list.filter(x => x.id !== curId).slice(0, 4); if (!show.length) return;
    box.innerHTML = show.map(p => '<a class="rc" href="' + esc(p.url) + '"><span class="rc-pic">' + (p.img ? '<img src="' + esc(p.img) + '" alt="">' : '<span class="bottle sm" style="--c:' + esc(p.color) + '"><i></i><b></b></span>') + '</span><span><b>' + esc(p.name) + '</b><small>' + esc(p.brand) + '</small></span><em>' + esc(p.price) + '</em></a>').join('');
    wrap.hidden = false;
  })();
  // Bandingkan parfum (maksimal 3, disimpan di browser)
  (function(){
    const KEY = 'ifr_cmp:'+base, B = base.replace(/\/$/, ''); let ids = []; try { ids = JSON.parse(localStorage.getItem(KEY) || '[]'); } catch (e) {}
    if (!Array.isArray(ids)) ids=[];
    const btns = $$('[data-cmp]'); if (!btns.length && !ids.length) return;
    const bar = document.createElement('div'); bar.className = 'cmpbar'; bar.hidden = true;
    bar.innerHTML = '<span id="cmpN"></span><a class="btn small" id="cmpGo" href="#">Bandingkan</a><button type="button" class="link" id="cmpClear">Kosongkan</button>'; document.body.appendChild(bar);
    function paint() {
      btns.forEach(b => { const on = ids.includes(b.dataset.cmp); b.classList.toggle('on', on); b.textContent = on ? '✓ Dibandingkan' : '+ Bandingkan'; });
      bar.hidden = ids.length === 0; $('#cmpN', bar).textContent = ids.length + ' parfum dipilih' + (ids.length < 2 ? ' (pilih minimal 2)' : '');
      const go = $('#cmpGo', bar); go.href = B + '/compare.php?ids=' + ids.join(','); go.classList.toggle('disabled', ids.length < 2);
      try { localStorage.setItem(KEY, JSON.stringify(ids)); } catch (_) {}
    }
    btns.forEach(b => b.addEventListener('click', () => {
      const id = b.dataset.cmp;
      if (ids.includes(id)) ids = ids.filter(x => x !== id); else if (ids.length >= 3) { toast('Maksimal 3 parfum untuk dibandingkan', 'error'); return; } else ids.push(id);
      paint();
    }));
    $('#cmpGo', bar).addEventListener('click', e => { if (ids.length < 2) { e.preventDefault(); toast('Pilih minimal 2 parfum', 'error'); } });
    $('#cmpClear', bar).addEventListener('click', () => { ids = []; paint(); });
    paint();
  })();
  // Show/Hide password: setiap kolom punya tombol sendiri dan bekerja independen
  $$('.pw-eye').forEach(b => b.addEventListener('click', () => {
    const inp = $(b.dataset.pw); if (!inp) return; const show = inp.type === 'password';
    inp.type = show ? 'text' : 'password'; b.classList.toggle('on', show); b.setAttribute('aria-pressed', show ? 'true' : 'false');
    b.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
  }));
  // Petunjuk langsung: password dan konfirmasi sama atau belum
  $$('input[data-match]').forEach(c => {
    const src = $(c.dataset.match), hint = $('.pw-hint[data-hint-for="#' + c.id + '"]'); if (!src || !hint) return;
    const upd = () => { if (!c.value) { hint.hidden = true; return; } const same = c.value === src.value; hint.hidden = false; hint.className = 'pw-hint ' + (same ? 'ok' : 'bad'); hint.textContent = same ? 'Password cocok' : 'Password belum sama'; };
    c.addEventListener('input', upd); src.addEventListener('input', upd);
  });
  // Confirm dialogs
  $$('[data-confirm]').forEach(f => f.addEventListener('submit', e => { if (!confirm(f.dataset.confirm)) e.preventDefault(); }));
})();
