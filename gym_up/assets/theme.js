// theme.js — runs on every page load
(function () {
    var saved = localStorage.getItem('gym_theme') || 'dark';
    if (saved === 'light') {
        document.documentElement.classList.add('light-mode');
        document.body && document.body.classList.add('light-mode');
    }
})();

document.addEventListener('DOMContentLoaded', function () {
    var saved = localStorage.getItem('gym_theme') || 'dark';

    // Apply to <body> (in case the IIFE ran before <body> existed)
    if (saved === 'light') {
        document.body.classList.add('light-mode');
    } else {
        document.body.classList.remove('light-mode');
    }

    // Sync the toggle checkbox
    var toggle = document.getElementById('themeSwitch');
    if (toggle) {
        toggle.checked = (saved === 'light');
        toggle.addEventListener('change', function () {
            var isLight = toggle.checked;
            document.body.classList.toggle('light-mode', isLight);
            document.documentElement.classList.toggle('light-mode', isLight);
            localStorage.setItem('gym_theme', isLight ? 'light' : 'dark');
        });
    }
});
