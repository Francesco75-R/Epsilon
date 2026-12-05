(function () {
  function init(box) {
    var pays = box.querySelector('[data-tel-pays]');
    var champ = box.querySelector('[data-tel-numero]');
    var aide = box.querySelector('[data-tel-erreur]');
    if (!pays || !champ) return;
    var texteAide = aide ? aide.textContent : '';

    var codes = Array.prototype.map.call(pays.options, function (o) {
      return { iso: o.value, dial: o.getAttribute('data-dial') || '' };
    }).sort(function (a, b) { return b.dial.length - a.dial.length; });

    function signaler(texte) { if (aide) aide.textContent = texte || texteAide; }

    function exemple() {
      var o = pays.options[pays.selectedIndex];
      champ.placeholder = o ? (o.getAttribute('data-exemple') || '') : '';
    }

    function nettoyer() {
      var v = champ.value;
      if (v.indexOf('@') !== -1) { v = v.replace(/@.*/, ''); signaler(box.getAttribute('data-msg-email')); }
      v = v.replace(/[^\d+\s().-]/g, '');

      var t = v.replace(/[\s().-]/g, '');
      var intl = null;
      if (t.charAt(0) === '+') intl = t.slice(1);
      else if (t.indexOf('00') === 0 && t.length > 2) intl = t.slice(2);
      if (intl) {
        for (var i = 0; i < codes.length; i++) {
          if (codes[i].dial && intl.indexOf(codes[i].dial) === 0) {
            pays.value = codes[i].iso;
            v = intl.slice(codes[i].dial.length);
            exemple();
            signaler('');
            break;
          }
        }
      }
      if (v !== champ.value) champ.value = v;
    }

    champ.addEventListener('input', nettoyer);
    champ.addEventListener('blur', function () {
      nettoyer();
      var n = champ.value.replace(/\D/g, '').length;
      if (champ.value && n < 6) signaler(box.getAttribute('data-msg-court'));
    });
    pays.addEventListener('change', exemple);

    var form = champ.form;
    if (form) {
      form.addEventListener('submit', function (e) {
        nettoyer();
        if (champ.value.indexOf('+') !== -1) {
          e.preventDefault();
          signaler(box.getAttribute('data-msg-pays'));
          champ.focus();
        }
      });
    }
  }

  document.addEventListener('DOMContentLoaded', function () {
    Array.prototype.forEach.call(document.querySelectorAll('[data-tel]'), init);
  });
})();
