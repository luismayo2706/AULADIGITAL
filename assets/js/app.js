/**
 * AULA DIGITAL UNOi · COBACH Guerrero · Plantel 16 Acapulco
 * Interacciones ligeras: menú, contraseña, mayúsculas y vista previa de usuario.
 */
(function () {
  'use strict';

  function q(sel, ctx) { return (ctx || document).querySelector(sel); }
  function qa(sel, ctx) { return Array.prototype.slice.call((ctx || document).querySelectorAll(sel)); }

  /* Menú público móvil */
  var menuBtn = q('#menu-btn');
  var nav = q('#nav-principal');
  if (menuBtn && nav) {
    menuBtn.addEventListener('click', function () {
      var abierto = nav.classList.toggle('esta-abierto');
      menuBtn.setAttribute('aria-expanded', abierto ? 'true' : 'false');
      menuBtn.setAttribute('aria-label', abierto ? 'Cerrar menú de navegación' : 'Abrir menú de navegación');
    });
    qa('a[href^="#"]', nav).forEach(function (a) {
      a.addEventListener('click', function () {
        if (window.innerWidth <= 860) {
          nav.classList.remove('esta-abierto');
          menuBtn.setAttribute('aria-expanded', 'false');
        }
      });
    });
  }

  /* Menú lateral del panel docente */
  var sidebarBtn = q('#btn-sidebar');
  var sidebar = q('#sidebar');
  var backdrop = q('#sidebar-backdrop');
  function cerrarSidebar() {
    if (sidebar) sidebar.classList.remove('esta-abierto');
    if (backdrop) backdrop.classList.remove('esta-visible');
    if (sidebarBtn) sidebarBtn.setAttribute('aria-expanded', 'false');
    document.body.classList.remove('menu-abierto');
  }
  if (sidebarBtn && sidebar) {
    sidebarBtn.addEventListener('click', function () {
      var abierto = sidebar.classList.toggle('esta-abierto');
      if (backdrop) backdrop.classList.toggle('esta-visible', abierto);
      sidebarBtn.setAttribute('aria-expanded', abierto ? 'true' : 'false');
      document.body.classList.toggle('menu-abierto', abierto);
    });
  }
  if (backdrop) backdrop.addEventListener('click', cerrarSidebar);
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') cerrarSidebar();
  });

  /* Mostrar / ocultar contraseña */
  qa('[data-ver]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var id = btn.getAttribute('data-ver');
      var input = q('#' + id);
      if (!input) return;
      var mostrar = input.type === 'password';
      input.type = mostrar ? 'text' : 'password';
      btn.setAttribute('aria-pressed', mostrar ? 'true' : 'false');
      btn.setAttribute('aria-label', mostrar ? 'Ocultar contraseña' : 'Mostrar contraseña');
      var use = btn.querySelector('use');
      if (use) {
        var href = use.getAttribute('href') || use.getAttribute('xlink:href') || '';
        var base = href.split('#')[0];
        use.setAttribute('href', base + '#' + (mostrar ? 'i-ojo-off' : 'i-ojo'));
        use.setAttribute('xlink:href', base + '#' + (mostrar ? 'i-ojo-off' : 'i-ojo'));
      }
    });
  });

  /* Forzar MAYÚSCULAS manteniendo posición del cursor */
  function aMayusculas(input) {
    var inicio = input.selectionStart;
    var fin = input.selectionEnd;
    var antes = input.value;
    var despues = antes.toLocaleUpperCase('es-MX');
    if (antes !== despues) {
      input.value = despues;
      try { input.setSelectionRange(inicio, fin); } catch (e) { /* noop */ }
    }
  }
  qa('[data-mayus]').forEach(function (input) {
    input.addEventListener('input', function () { aMayusculas(input); });
    input.addEventListener('blur', function () { aMayusculas(input); });
  });

  /* Vista previa de usuario en registro */
  function normalizar(str) {
    return (str || '')
      .toLowerCase()
      .normalize('NFD')
      .replace(/[\u0300-\u036f]/g, '')
      .replace(/ñ/g, 'n')
      .replace(/[^a-z0-9]+/g, ' ')
      .trim();
  }
  function usuarioBase(nombres, paterno) {
    var n = normalizar(nombres).split(/\s+/).filter(Boolean)[0] || '';
    var p = normalizar(paterno).split(/\s+/).filter(Boolean).join('') || '';
    if (!n || !p) return '';
    return (n.substring(0, 24) + '.' + p.substring(0, 30));
  }

  var regNombres = q('#nombres');
  var regPaterno = q('#apellido_paterno');
  var regPreview = q('#usuario-preview');
  var regUsuarioHidden = q('#usuario_generado');
  function actualizarPreview() {
    if (!regPreview) return;
    var base = usuarioBase(regNombres ? regNombres.value : '', regPaterno ? regPaterno.value : '');
    if (base) {
      regPreview.textContent = base;
      regPreview.classList.remove('preview-usuario__valor--vacio');
      if (regUsuarioHidden) regUsuarioHidden.value = base;
    } else {
      regPreview.textContent = 'Se generará con tu nombre y apellido paterno';
      regPreview.classList.add('preview-usuario__valor--vacio');
      if (regUsuarioHidden) regUsuarioHidden.value = '';
    }
  }
  if (regNombres) regNombres.addEventListener('input', actualizarPreview);
  if (regPaterno) regPaterno.addEventListener('input', actualizarPreview);
  if (regNombres || regPaterno) actualizarPreview();

  /* CURP: limpieza suave (ya va en mayúsculas por data-mayus) */
  var curpInput = q('#curp');
  if (curpInput) {
    curpInput.addEventListener('input', function () {
      var limpio = curpInput.value.toLocaleUpperCase('es-MX').replace(/[^A-Z0-9]/g, '').substring(0, 18);
      if (curpInput.value !== limpio) {
        var pos = curpInput.selectionStart;
        curpInput.value = limpio;
        try { curpInput.setSelectionRange(pos, pos); } catch (e) { /* noop */ }
      }
      var ayuda = q('#curp-ayuda');
      if (ayuda) {
        if (limpio.length === 0) {
          ayuda.textContent = '18 caracteres, tal como aparece en tu documento.';
          ayuda.className = 'ayuda';
        } else if (limpio.length < 18) {
          ayuda.textContent = 'Lleva ' + limpio.length + ' de 18 caracteres.';
          ayuda.className = 'ayuda';
        } else {
          ayuda.textContent = 'CURP completa (18 caracteres). Se validará al registrar.';
          ayuda.className = 'ayuda';
          ayuda.style.color = '#0A5F35';
        }
      }
    });
  }

  /* Matrícula: solo alfanumérico y guion */
  var matInput = q('#matricula');
  if (matInput) {
    matInput.addEventListener('input', function () {
      var limpio = matInput.value.toLocaleUpperCase('es-MX').replace(/[^A-Z0-9\-]/g, '').substring(0, 20);
      if (matInput.value !== limpio) matInput.value = limpio;
    });
  }

  /* Reglas de contraseña en vivo */
  var pass1 = q('#password');
  var pass2 = q('#password_confirmacion');
  function revisarPassword() {
    if (!pass1) return;
    var v = pass1.value || '';
    var reglas = {
      len: v.length >= 8,
      letra: /[A-Za-z]/.test(v),
      numero: /[0-9]/.test(v)
    };
    Object.keys(reglas).forEach(function (k) {
      var el = q('[data-regla="' + k + '"]');
      if (!el) return;
      el.classList.toggle('regla--ok', reglas[k]);
      var use = el.querySelector('use');
      if (use) {
        var href = (use.getAttribute('href') || '').split('#')[0];
        var icono = reglas[k] ? 'i-check' : 'i-info';
        use.setAttribute('href', href + '#' + icono);
        use.setAttribute('xlink:href', href + '#' + icono);
      }
    });
    var coincide = q('[data-regla="coincide"]');
    if (coincide && pass2) {
      var ok = v.length > 0 && pass2.value.length > 0 && v === pass2.value;
      coincide.classList.toggle('regla--ok', ok);
      var use2 = coincide.querySelector('use');
      if (use2) {
        var href2 = (use2.getAttribute('href') || '').split('#')[0];
        var icono2 = ok ? 'i-check' : 'i-info';
        use2.setAttribute('href', href2 + '#' + icono2);
        use2.setAttribute('xlink:href', href2 + '#' + icono2);
      }
    }
  }
  if (pass1) { pass1.addEventListener('input', revisarPassword); }
  if (pass2) { pass2.addEventListener('input', revisarPassword); }

  /* Evitar doble envío */
  qa('form[data-once]').forEach(function (form) {
    form.addEventListener('submit', function () {
      var btn = form.querySelector('[type="submit"]');
      if (btn && !btn.disabled) {
        btn.dataset.labelOriginal = btn.innerHTML;
        btn.disabled = true;
        btn.style.opacity = '0.75';
        btn.innerHTML = 'Procesando...';
        // Se re-habilita si el navegador detiene el envío por validación nativa.
        setTimeout(function () {
          if (!form.checkValidity()) {
            btn.disabled = false;
            btn.style.opacity = '';
            btn.innerHTML = btn.dataset.labelOriginal || 'Continuar';
          }
        }, 0);
      }
    });
  });

  /* Auto-ocultar alertas flash tras unos segundos (solo éxito) */
  qa('[data-autocerrar]').forEach(function (el) {
    setTimeout(function () {
      el.style.transition = 'opacity .35s ease, transform .35s ease';
      el.style.opacity = '0';
      el.style.transform = 'translateY(-6px)';
      setTimeout(function () { if (el.parentNode) el.parentNode.removeChild(el); }, 350);
    }, 5000);
  });
})();
/* Tema claro/oscuro */
(function(){
  var root = document.documentElement;
  function temaActual(){ return root.getAttribute('data-theme') === 'dark' ? 'dark' : 'light'; }
  function aplicar(tema, guardar){
    if(tema === 'dark'){ root.setAttribute('data-theme','dark'); }
    else { root.setAttribute('data-theme','light'); }
    if(guardar){ try{ localStorage.setItem('aula-tema', tema); }catch(e){} }
    document.querySelectorAll('[data-tema-btn]').forEach(function(btn){
      var oscuro = tema === 'dark';
      btn.setAttribute('aria-label', oscuro ? 'Cambiar a modo claro' : 'Cambiar a modo oscuro');
      btn.setAttribute('title', oscuro ? 'Cambiar a modo claro' : 'Cambiar a modo oscuro');
    });
  }
  // sincronizar estado inicial de botones
  aplicar(temaActual(), false);
  document.querySelectorAll('[data-tema-btn]').forEach(function(btn){
    btn.addEventListener('click', function(){ aplicar(temaActual() === 'dark' ? 'light' : 'dark', true); });
  });
})();
/* PWA Service Worker */
(function(){
  if (!('serviceWorker' in navigator)) return;
  window.addEventListener('load', function(){
    var baseMeta = document.querySelector('meta[name="app-base"]');
    var base = baseMeta ? baseMeta.getAttribute('content') : './';
    var swUrl = base + 'sw.js';
    navigator.serviceWorker.register(swUrl, { scope: base }).catch(function(){});
  });
})();
/* PWA install prompt */
(function(){
  var deferred = null;
  var btns = function(){ return Array.prototype.slice.call(document.querySelectorAll('[data-instalar-app]')); };
  function mostrar(show){
    btns().forEach(function(b){ b.style.display = show ? '' : 'none'; });
  }
  window.addEventListener('beforeinstallprompt', function(e){
    e.preventDefault();
    deferred = e;
    mostrar(true);
  });
  document.addEventListener('click', function(e){
    var btn = e.target.closest ? e.target.closest('[data-instalar-app]') : null;
    if(!btn) return;
    e.preventDefault();
    if(deferred){
      deferred.prompt();
      deferred.userChoice.finally(function(){ deferred = null; mostrar(false); });
    } else {
      var isIos = /iphone|ipad|ipod/i.test(navigator.userAgent);
      var msg = isIos
        ? 'En iPhone/iPad: pulsa Compartir y luego "Agregar a pantalla de inicio".'
        : 'Para instalar: abre el menú del navegador y elige "Instalar app" o "Agregar a pantalla principal".';
      alert(msg);
    }
  });
  window.addEventListener('appinstalled', function(){ deferred = null; mostrar(false); });
})();
