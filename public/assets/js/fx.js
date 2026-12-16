(function () {
  'use strict';
  // --- aparición al deslizar
  var els = [].slice.call(document.querySelectorAll('.reveal,.reveal-l,.reveal-r'));
  els.forEach(function (el, i) { if (!el.style.getPropertyValue('--d')) el.style.setProperty('--d', (i % 4) * 70 + 'ms'); });
  if ('IntersectionObserver' in window) {
    var io = new IntersectionObserver(function (es) { es.forEach(function (e) { if (e.isIntersecting) { e.target.classList.add('in'); io.unobserve(e.target); } }); }, { threshold: .12, rootMargin: '0px 0px -30px 0px' });
    els.forEach(function (el) { io.observe(el); });
  } else els.forEach(function (el) { el.classList.add('in'); });

  // --- inclinación 3D con el puntero
  if (window.matchMedia('(hover:hover)').matches) {
    document.querySelectorAll('.tilt').forEach(function (c) {
      c.addEventListener('pointermove', function (e) {
        var r = c.getBoundingClientRect(), x = (e.clientX - r.left) / r.width - .5, y = (e.clientY - r.top) / r.height - .5;
        c.style.transform = 'perspective(800px) rotateY(' + (x * 9) + 'deg) rotateX(' + (-y * 9) + 'deg) translateZ(6px)';
      });
      c.addEventListener('pointerleave', function () { c.style.transform = ''; });
    });
    var sc = document.querySelector('.scene .phone');
    if (sc) document.addEventListener('pointermove', function (e) { var x = e.clientX / innerWidth - .5; sc.style.marginLeft = (x * 24) + 'px'; });
  }

  // --- onda al tocar botones
  document.addEventListener('pointerdown', function (e) {
    var b = e.target.closest('.btn'); if (!b) return;
    var r = b.getBoundingClientRect(), s = Math.max(r.width, r.height), d = document.createElement('span');
    d.className = 'ripple'; d.style.cssText = 'width:' + s + 'px;height:' + s + 'px;left:' + (e.clientX - r.left - s / 2) + 'px;top:' + (e.clientY - r.top - s / 2) + 'px';
    b.appendChild(d); setTimeout(function () { d.remove(); }, 600);
  });

  // --- números que suben
  document.querySelectorAll('.kpi b').forEach(function (b) {
    var m = b.textContent.match(/^(\$?)([\d,]+)(\.\d+)?$/); if (!m) return;
    var end = parseFloat((m[2] + (m[3] || '')).replace(/,/g, '')), dec = m[3] ? m[3].length - 1 : 0, t0 = performance.now();
    function f(t) { var p = Math.min(1, (t - t0) / 900), v = end * (1 - Math.pow(1 - p, 3)); b.textContent = m[1] + v.toLocaleString('es-MX', { minimumFractionDigits: dec, maximumFractionDigits: dec }); if (p < 1) requestAnimationFrame(f); }
    requestAnimationFrame(f);
  });

  // --- PWA: service worker + botón de instalar
  if ('serviceWorker' in navigator) window.addEventListener('load', function () { navigator.serviceWorker.register('/sw.js').catch(function () {}); });
  var dp, bar = document.getElementById('install');
  window.addEventListener('beforeinstallprompt', function (e) { e.preventDefault(); dp = e; if (bar && !localStorage.getItem('noinst')) bar.classList.add('show'); });
  if (bar) {
    bar.querySelector('.go').addEventListener('click', function () { if (dp) { dp.prompt(); dp = null; } bar.classList.remove('show'); });
    bar.querySelector('.no').addEventListener('click', function () { localStorage.setItem('noinst', '1'); bar.classList.remove('show'); });
    var ios = /iphone|ipad/i.test(navigator.userAgent) && !navigator.standalone;
    if (ios && !localStorage.getItem('noinst')) { bar.querySelector('span').textContent = 'Instálala: toca Compartir y «Agregar a inicio»'; bar.querySelector('.go').style.display = 'none'; bar.classList.add('show'); }
  }
})();
