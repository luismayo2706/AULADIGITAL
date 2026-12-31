/**
 * AULA DIGITAL UNOi · charts.js
 * Reservado para mejoras progresivas de gráficas.
 * Las gráficas principales se renderizan como SVG en el servidor (Graficas.php),
 * por lo que funcionan sin JavaScript y también se usan como referencia visual.
 */
(function () {
  'use strict';
  // Animación suave de barras de progreso cuando entran al viewport.
  var barras = Array.prototype.slice.call(document.querySelectorAll('.barra > span'));
  if (!barras.length || !('IntersectionObserver' in window)) return;

  barras.forEach(function (el) {
    var w = el.style.width;
    if (!w) return;
    el.dataset.ancho = w;
    el.style.width = '0%';
  });

  var obs = new IntersectionObserver(function (entries) {
    entries.forEach(function (entry) {
      if (entry.isIntersecting) {
        var el = entry.target;
        el.style.width = el.dataset.ancho || '0%';
        obs.unobserve(el);
      }
    });
  }, { threshold: 0.2 });

  barras.forEach(function (el) { obs.observe(el); });
})();
