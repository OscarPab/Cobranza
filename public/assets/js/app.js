(function () {
  'use strict';
  const $ = (s, r) => (r || document).querySelector(s);
  const $$ = (s, r) => [...(r || document).querySelectorAll(s)];
  const CSRF = (document.querySelector('meta[name=csrf]') || {}).content || '';

  function toast(msg) {
    const t = document.createElement('div');
    t.className = 'toast'; t.textContent = msg; document.body.appendChild(t);
    setTimeout(() => t.remove(), 2600);
  }
  window.cbToast = toast;

  async function post(url, data) {
    const r = await fetch(url, { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF': CSRF }, body: JSON.stringify(data || {}) });
    const j = await r.json().catch(() => ({}));
    if (!r.ok) throw new Error(j.error || 'Error ' + r.status);
    return j;
  }
  window.cbPost = post;

  // ---- Panel: acciones por cobro
  document.addEventListener('click', async e => {
    const b = e.target.closest('[data-act]');
    if (!b) return;
    const id = +b.dataset.id;
    try {
      if (b.dataset.act === 'copy') {
        await navigator.clipboard.writeText(b.dataset.url); toast('✔ Enlace copiado');
      } else if (b.dataset.act === 'remind') {
        post('api.php', { a: 'remind', id }).catch(() => {}); // cuenta el recordatorio y deja que el enlace de WhatsApp abra
      } else if (b.dataset.act === 'paid') {
        const m = b.dataset.method;
        if (!confirm('¿Confirmas que ya te pagaron en ' + m + '?')) return;
        await post('api.php', { a: 'paid', id, method: m }); toast('✅ Marcado como pagado'); setTimeout(() => location.reload(), 700);
      } else if (b.dataset.act === 'cancel') {
        if (!confirm('¿Cancelar este cobro?')) return;
        await post('api.php', { a: 'cancel', id }); setTimeout(() => location.reload(), 300);
      }
    } catch (err) { toast('⚠ ' + err.message); }
  });

  // ---- Filtro por pestañas en el panel
  const tabs = $$('.tab[data-f]');
  if (tabs.length) {
    const apply = f => {
      tabs.forEach(t => t.classList.toggle('on', t.dataset.f === f));
      $$('.row[data-s]').forEach(r => { r.hidden = !(f === 'todos' || r.dataset.s === f); });
      const any = $$('.row[data-s]').some(r => !r.hidden);
      const em = $('#emptyRows'); if (em) em.hidden = any;
    };
    tabs.forEach(t => t.addEventListener('click', () => { apply(t.dataset.f); history.replaceState(null, '', '#' + t.dataset.f); }));
    apply((location.hash || '').slice(1) || tabs[0].dataset.f);
  }

  // ---- Panel: se actualiza solo cuando entra un pago
  const live = $('#live');
  if (live) {
    let sig = live.dataset.sig;
    setInterval(async () => {
      try {
        const r = await fetch('api.php?a=state', { cache: 'no-store' }); const d = await r.json();
        if (d.sig && d.sig !== sig) { toast('💸 ¡Entró un pago!'); setTimeout(() => location.reload(), 900); sig = d.sig; }
      } catch (e) { /* reintenta */ }
    }, 6000);
  }

  // ---- Alta: la etiqueta del día cambia según la frecuencia
  const fr = $('#frequency'), dd = $('#due_day_label'), dday = $('#due_day');
  if (fr && dd) {
    const upd = () => {
      const f = fr.value;
      if (f === 'semanal') { dd.textContent = 'Día de la semana'; dday.innerHTML = ['lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado', 'domingo'].map((n, i) => `<option value="${i + 1}">${n}</option>`).join(''); }
      else if (f === 'unico') { dd.textContent = 'Se cobra el día de inicio'; dday.innerHTML = '<option value="1">—</option>'; dday.disabled = true; return; }
      else { dd.textContent = f === 'quincenal' ? 'Primer día de cobro (1 a 15)' : 'Día del mes en que vence'; const max = f === 'quincenal' ? 15 : 28; dday.innerHTML = Array.from({ length: max }, (_, i) => `<option value="${i + 1}">${i + 1}</option>`).join(''); }
      dday.disabled = false; if (dday.dataset.v) dday.value = dday.dataset.v;
    };
    fr.addEventListener('change', () => { dday.dataset.v = ''; upd(); }); upd();
  }
})();
