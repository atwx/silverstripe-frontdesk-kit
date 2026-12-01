<%-- Light or dark before the first paint, so dark mode does not flash white.
     Place in <head>, before the stylesheets. The choice (system, light, dark)
     is kept per browser under "fdk-theme" (client/src/js/theme.js,
     docs/theme.md). $LegacyKey (optional): an app's former key, taken over
     once so nobody loses their choice. The code comes from View\FrontdeskThemeScript,
     so a CSP can allow exactly it by its hash (View\FrontdeskCsp, docs/csp.md). --%>
<script>$FrontdeskThemeScriptCode($LegacyKey).RAW</script>
