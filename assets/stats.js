(function () {
    'use strict';

    var wrapper = document.querySelector('.doupple-avt-dashboard');
    if (!wrapper) {
        return;
    }

    var buttons = wrapper.querySelectorAll('[data-theme-choice]');
    var allowedThemes = ['light', 'dark', 'mono'];

    function applyTheme(theme) {
        if (allowedThemes.indexOf(theme) === -1) {
            theme = 'light';
        }
        wrapper.setAttribute('data-theme', theme);
        buttons.forEach(function (button) {
            button.setAttribute('aria-pressed', button.getAttribute('data-theme-choice') === theme ? 'true' : 'false');
        });
    }

    var savedTheme = 'light';
    try {
        savedTheme = window.localStorage.getItem('doupple_avt_theme') || 'light';
    } catch (error) {
        savedTheme = 'light';
    }
    applyTheme(savedTheme);

    buttons.forEach(function (button) {
        button.addEventListener('click', function () {
            var theme = button.getAttribute('data-theme-choice');
            applyTheme(theme);
            try {
                window.localStorage.setItem('doupple_avt_theme', theme);
            } catch (error) {
                // The theme still applies for this page view if storage is unavailable.
            }
        });
    });
})();
