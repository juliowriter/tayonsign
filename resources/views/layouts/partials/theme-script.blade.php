<script>
    (function () { try { if (localStorage.getItem('appTheme') === 'light') document.body.classList.remove('wl-dark'); } catch (e) {} })();
    function wlThemeIcon() {
        document.querySelectorAll('.js-theme-icon').forEach(function (i) {
            i.className = 'js-theme-icon mdi ' + (document.body.classList.contains('wl-dark') ? 'mdi-white-balance-sunny' : 'mdi-weather-night');
        });
    }
    function wlToggleTheme() {
        var dark = document.body.classList.toggle('wl-dark');
        try { localStorage.setItem('appTheme', dark ? 'dark' : 'light'); } catch (e) {}
        wlThemeIcon();
        window.dispatchEvent(new CustomEvent('theme-changed', { detail: { dark: dark } }));
    }
    document.addEventListener('DOMContentLoaded', wlThemeIcon);
</script>
