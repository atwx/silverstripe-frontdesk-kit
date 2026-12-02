# View transitions

Smooth changes between pages: the browser blends from one page to the next
(cross-document view transitions) while the sidebar, the top bar, the phone
header and the bar at the bottom stay put; only the page fades out and rises
in. The sidebar keeps its scroll position from page to page. Pages still load
as usual; nothing in the app changes.

## Switching it on

In `<head>`, e.g. next to the theme script ([theme.md](theme.md)):

```html
<% include Atwx\SilverstripeFrontdeskKit\Includes\FrontdeskViewTransitions %>
```

Both pages of a change need it, so put it where every page's head is built
(e.g. `Includes/AppHead`, which also serves the kit's own pages through
`Includes/FrontdeskAssets`).

## What it does

- `client/dist/frontdesk-transitions.css`: `@view-transition { navigation:
  auto }`; `view-transition-name` for `.fdk-sidebar`, `.fdk-topbar`,
  `.fdk-mobile-header`, `.fdk-mobilebar` (shown at once, no cross-fade, group
  animation zeroed so the frame hands back to the live DOM right away instead
  of holding its pre-`createIcons()` snapshot for the UA's default 250ms) and
  `.fdk-main` (out in 120ms, in with a slight rise in 220ms). Off with
  `prefers-reduced-motion`.
- `client/dist/frontdesk-transitions.js` (small, not bundled, in `<head>`):
  keeps the scroll position of the sidebar's middle (`data-fdk-sidebar-scroll`)
  in `sessionStorage` and sets it before the new page is shown (`pagereveal`),
  again after a tree is drawn (`fdk-tree:ready`).
- `<link rel="expect" href="#fdk-sidebar-end" blocking="render">`: the new page
  is shown once its sidebar is complete, so the frame never flickers. Pages
  without a sidebar are shown when they are parsed.
- The sidebar tree's script (`frontdesk-tree.js`, [sidebar-tree.md](sidebar-tree.md))
  runs right after its tree, so Wunderbaum is in place before the page is shown.

Browsers without cross-document view transitions load pages as before. No
inline code: a strict Content-Security-Policy ([csp.md](csp.md)) needs nothing
extra.

## Own parts of the frame

Something else that should stay put across pages gets its own name in the
app's CSS, with the same "at once" treatment:

```css
.app-statusbar { view-transition-name: app-statusbar; }
::view-transition-group(app-statusbar) { animation-duration: 0s; }
::view-transition-old(app-statusbar) { animation: none; opacity: 0; }
::view-transition-new(app-statusbar) { animation: none; }
```

Zero the group's animation duration too, not just old/new: without it the
frame holds its "new" snapshot (captured right when the page is revealed, so
before anything that fills in on `DOMContentLoaded`, e.g. icons) for the UA's
default 250ms before handing over to the live DOM.

A name must be unique on a page; an element hidden with `display: none` is
left out.
