# Content-Security-Policy

Most of the kit loads from files (`frontdesk.js`, `frontdesk-tree.js`). The
exceptions are inline scripts that must run before the first paint, today
`Includes/FrontdeskThemeScript` ([theme.md](theme.md)). An app with a CSP
without `'unsafe-inline'` allows exactly those by their hashes:

```yaml
Atwx\SilverstripeFrontdeskKit\View\FrontdeskCsp:
  theme_legacy_keys: ['fb-theme']   # the LegacyKey passed to FrontdeskThemeScript, if any
```

```php
use Atwx\SilverstripeFrontdeskKit\View\FrontdeskCsp;

$policy[] = "script-src 'self' " . implode(' ', FrontdeskCsp::scriptHashes());
```

The script's code comes from `View\FrontdeskThemeScript::code()`, so the hash
always matches what the template renders.

Data for scripts sits in `<script type="application/json">` blocks (e.g. the
tree's config); browsers do not run those, a CSP does not need to allow them.

Not covered: inline event handlers (`onclick="…"`) on some of the kit's list,
detail and dialog templates. A hash only allows those with
`'unsafe-hashes'`; they are meant to move into `frontdesk.js` over time. The
app shell, top bar, toasts, the settings page and the tree have none.
