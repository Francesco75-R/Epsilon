(function () {
  function chiffres(el) { return (el.value || '').replace(/\D/g, ''); }

  function cases(form) {
    var l = form.querySelectorAll('.otp-digit');
    if (!l.length) l = form.querySelectorAll('input[maxlength="1"]');
    if (!l.length) l = document.querySelectorAll('.otp-digit');
    return Array.prototype.slice.call(l);
  }

  function code(form) {
    var c = cases(form);
    if (c.length) return c.map(chiffres).join('');
    var h = form.querySelector('input[name="code"]');
    return h ? chiffres(h) : '';
  }

  function maj(btn) {
    var form = btn.form || btn.closest('form');
    if (!form) return;
    var ok = /^\d{6}$/.test(code(form)) && btn.dataset.envoi !== '1';
    btn.disabled = !ok;
    btn.setAttribute('aria-disabled', ok ? 'false' : 'true');
    var aide = form.querySelector('[data-valider-aide]') || document.querySelector('[data-valider-aide]');
    if (aide) aide.hidden = ok;
  }

  function tout() {
    Array.prototype.forEach.call(document.querySelectorAll('[data-valider]'), maj);
  }

  var CHAMPS = '.otp-digit, input[maxlength="1"], input[name="code"]';
  ['input', 'change', 'keyup', 'paste', 'cut'].forEach(function (ev) {
    document.addEventListener(ev, function (e) {
      if (e.target && e.target.matches && e.target.matches(CHAMPS)) setTimeout(tout, 0);
    }, true);
  });

  document.addEventListener('epsilon:code-scanne', tout);
  window.addEventListener('pageshow', function () {
    Array.prototype.forEach.call(document.querySelectorAll('[data-valider]'), function (b) { delete b.dataset.envoi; });
    tout();
  });

  document.addEventListener('submit', function (e) {
    var form = e.target;
    var btn = form.querySelector && form.querySelector('[data-valider]');
    if (!btn) return;
    if (!/^\d{6}$/.test(code(form)) || btn.dataset.envoi === '1') {
      e.preventDefault();
      var vide = cases(form).filter(function (c) { return !c.value; })[0];
      if (vide) vide.focus();
      return;
    }
    btn.dataset.envoi = '1';
    setTimeout(function () { delete btn.dataset.envoi; tout(); }, 8000);
  }, true);

  setInterval(function () { if (!document.hidden) tout(); }, 400);

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', tout);
  else tout();
})();
