# Topbar

`Includes/FrontdeskTopbar` is a sticky bar below the header/sidebar: the
page's title, a segmented view switch, a client-side filter or server-side
search, and raw HTML slots for view-specific actions. It is fully decoupled
from the sidebar (see [sidebar.md](sidebar.md)) — either can be used without
the other.

```html
<% include Atwx\SilverstripeFrontdeskKit\Includes\FrontdeskTopbar %>
```

It reads `$Topbar` (built with `View\FrontdeskTopbar`'s fluent builder, see
below) and falls back to the page's own `$Title` when no explicit title was
set.

The kit deliberately keeps this generic: there is no date-navigation or
"whose entries" person-filter concept here, those belong to a task-management
app, not to a generic UI building block. A project builds its own such widget
and plugs it into `extra()` (see below).

## Building `$Topbar`

```php
use Atwx\SilverstripeFrontdeskKit\View\FrontdeskTopbar;

$topbar = FrontdeskTopbar::create()
    ->title('Playspace Alpha', '(12 games)')
    ->views([
        ['Active', 'games?view=active', true],
        ['Archived', 'games?view=archived', false],
    ])
    ->search('games', $query, ['view' => 'active'], null, (bool) $query, 'Search games…', 'games?view=active')
    ->actions('<a href="games/new" class="btn btn-sm btn-primary">New game</a>');

$data->Topbar = $topbar->data();
```

- `title($title, $note = null)`: the page's title, with an optional lighter
  note next to it (a count, a subtitle, …).
- `lead($html)`: raw HTML replacing the title area entirely (e.g.
  breadcrumbs); takes priority over `title()`.
- `views($views)`: a segmented switch, each entry `[$title, $link, $active]`.
- `filter($placeholder = null)`: a client-side filter input (`data-topbar-filter`
  in the kit's JS) that filters the page's own content as the member types —
  the page wires up what "filtering" means (e.g. hiding non-matching rows).
- `search($action, $query, $hidden = [], $fields = null, $active = false, $placeholder = null, $resetLink = null)`:
  a server-side GET search form; `$hidden` is `name => value` of extra hidden
  fields (empty/null ones are dropped), `$fields` is raw HTML of extra form
  fields, `$resetLink` shows a "Reset" link next to the field.
- `actions($html)`: raw HTML of view-specific action buttons, on the right.
- `extra($html)`: raw HTML of app-specific controls the kit knows nothing
  about (e.g. a date-navigation widget), rendered in the same row, before
  `actions()`'s output.
- `panels($html)`: raw HTML of further panels below the bar, each a
  `<div data-topbar-panel="name" hidden>` opened by a
  `<button data-topbar-toggle="name">` in `extra()` (e.g. picking a person);
  they open, close and lie over the content like the search panel.

`filter()` and `search()` are mutually exclusive (the later call wins): the
topbar shows at most one search/filter control, toggled open by the magnifier
button.

## Fullscreen / focus mode

`Includes/FrontdeskFullscreenButton` toggles a "focus mode" (`.fdk-focus` on
`<html>`, plus the browser's Fullscreen API where supported): it hides the
Sidebar, MobileBar and Statusbar — **never the Topbar itself**, which stays
visible so its search/actions remain reachable in focus mode.

```html
<% include Atwx\SilverstripeFrontdeskKit\Includes\FrontdeskFullscreenButton %>
```

Already included at the end of `FrontdeskTopbar`'s action row; include it
again elsewhere only if a project needs a second trigger.

## CSS layout variables

- `--fdk-topbar`: a static layout constant (`4rem` below `lg`, `0px` from `lg`
  up and whenever `.fdk-focus` is set) — for reserving space below a fixed app
  header that sits above the topbar on small screens.
- `--fdk-bar` (set by `main.js`'s `ResizeObserver`, not a static CSS var): the
  topbar's own *measured* height, for anything that needs to sit right below
  it regardless of how much it has wrapped (long titles, many view buttons).

These two are intentionally distinct: one is a constant from the stylesheet,
the other follows the topbar's actual rendered height.

## Overriding

`Includes/FrontdeskTopbar` and `Includes/FrontdeskFullscreenButton` are
templates like any other; override them the same way as
`Includes/FrontdeskHeader` (see [navigation.md](navigation.md)).
