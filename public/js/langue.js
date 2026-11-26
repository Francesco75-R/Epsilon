(function () {
    'use strict';
    window.T = window.T || {};
    window.t = function (key, replacements) {
        let value = window.T[key] || key;
        if (replacements) Object.keys(replacements).forEach(name => {
            value = value.replaceAll(':' + name, String(replacements[name]));
        });
        return value;
    };
})();
