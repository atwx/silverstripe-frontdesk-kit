<%-- Light or dark before the first paint, so dark mode does not flash white.
     Place in <head>, before the stylesheets. The choice (system, light, dark)
     is kept per browser under "fdk-theme" (client/src/js/theme.js,
     docs/theme.md). $LegacyKey (optional): an app's former key, taken over
     once so nobody loses their choice. --%>
<script>
    (function () {
        var choice = 'system';
        try {
            choice = localStorage.getItem('fdk-theme')<% if $LegacyKey %> || localStorage.getItem('$LegacyKey.JS')<% end_if %> || 'system';
            <% if $LegacyKey %>if (localStorage.getItem('$LegacyKey.JS') !== null) {
                localStorage.setItem('fdk-theme', choice);
                localStorage.removeItem('$LegacyKey.JS');
            }<% end_if %>
        } catch (e) {}
        var dark = choice === 'dark' || (choice === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
        document.documentElement.setAttribute('data-theme', dark ? 'dark' : 'light');
    })();
</script>
