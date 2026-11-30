# MobileBar

`Includes/FrontdeskMobileBar` is a tab bar fixed to the bottom of the screen
below `lg`, replacing the sidebar's navigation on phones/tablets. It is
optional and decoupled from the sidebar — a project using
[sidebar.md](sidebar.md) is not required to also use this, and vice versa.

```html
<% include Atwx\SilverstripeFrontdeskKit\Includes\FrontdeskMobileBar %>
```

It accepts:

- `$Leading` (`ArrayList`, same entry shape as
  `Navigation\FrontdeskSidebarEntries::entries()`, see [sidebar.md](sidebar.md)):
  the main tabs, icon above label.
- `$CenterAction` (optional, raw HTML): a slot for a project-specific center
  button (e.g. a quick-capture action) — the kit renders it as-is, between
  `$Leading` and the "More" dropdown, and knows nothing about what it does.
  The class `.fdk-mobilebar-add` is available for a raised, circular button
  look matching the surrounding tabs.
- `$More` (same entry shape) + `$MoreActive` (bool): further destinations in a
  "More" dropdown (opens upward), its trigger highlighted when `$MoreActive`.
- `$Trailing` (optional, same entry shape as `$Leading`): additional static
  tabs rendered after the "More" dropdown (e.g. a dedicated search tab).

```php
use Atwx\SilverstripeFrontdeskKit\Navigation\FrontdeskSidebarEntries;

$data->Leading = FrontdeskSidebarEntries::entries([
    ['icon' => 'layout-grid', 'title' => 'Overview', 'link' => 'overview'],
    ['icon' => 'box', 'title' => 'Games', 'link' => 'games', 'count' => 12],
    ['icon' => 'trophy', 'title' => 'Leaderboards', 'link' => 'leaderboards'],
], $url);
$data->CenterAction = '<button type="button" class="fdk-mobilebar-add btn btn-primary btn-circle" data-quick-capture>…</button>';
$data->More = FrontdeskSidebarEntries::entries([
    ['icon' => 'languages', 'title' => 'Languages', 'link' => 'languages'],
    ['icon' => 'settings', 'title' => 'Settings', 'link' => 'settings', 'permission' => 'ADMIN'],
], $url);
$data->MoreActive = $data->More->find('Active', true) !== null;
$data->Trailing = FrontdeskSidebarEntries::entries([
    ['icon' => 'search', 'title' => 'Search', 'link' => 'search'],
], $url);
```

## Indicators on small tabs

A `$Leading`/`$Trailing` entry's indicators (see [sidebar.md](sidebar.md)) are
shown at most one at a time, as a small corner-overlay badge on the icon —
mobile space is tight, so only the first indicator is shown, as
`badge-{variant} badge-xs` positioned absolutely. A `plain` indicator (muted
text in the sidebar) becomes a neutral badge here instead, since there is no
room for plain text in the corner.

## CSS

`.fdk-mobilebar*` in `preset.css` sizes its tabs with
`grid-auto-flow: column; grid-auto-columns: 1fr` — any combination of
`$Leading`/`$CenterAction`/`$More`/`$Trailing` a project actually uses sizes
evenly, there is no assumption of a fixed number of tabs. Safe-area-inset
padding, the active color/font-weight treatment and the raised "add" button
style are all included; `.fdk-focus .fdk-mobilebar { display: none; }` hides
it in the topbar's focus mode (see [topbar.md](topbar.md)).

## Overriding

`Includes/FrontdeskMobileBar` and `Includes/FrontdeskMobileBarTab` are
templates like any other; override them the same way as
`Includes/FrontdeskHeader` (see [navigation.md](navigation.md)).
