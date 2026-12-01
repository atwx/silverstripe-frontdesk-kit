# Sidebar

`Includes/FrontdeskSidebar` is the kit's vertical navigation: a fixed-width
shell with a scrollable middle section and a fixed header/footer, meant to
replace the ad-hoc sidebars that consuming apps (friendlyboard, friendlyplay, …)
currently build themselves.

```html
<% include Atwx\SilverstripeFrontdeskKit\Includes\FrontdeskSidebar %>
```

A project's controller builds the variables the template reads (there is no
config-driven convention like `FrontdeskNavigation`'s, since every app's areas
are too different for one shape to fit): `$Icon`, `$Brand`, `$Switcher`,
`$Sections`, `$Tools`, `$ToolsOpen`, `$CurrentMember`, `$MemberName`,
`$FooterExtra`.

## Entries: `FrontdeskSidebarEntries::entries()`

`Navigation\FrontdeskSidebarEntries::entries(array $rows, ?string $url = null)`
turns a plain array of rows into the `ArrayList` the sidebar (and the mobile
bar, see [mobilebar.md](mobilebar.md)) render. Each row:

```php
use Atwx\SilverstripeFrontdeskKit\Navigation\FrontdeskSidebarEntries;

$items = FrontdeskSidebarEntries::entries([
    ['icon' => 'layout-grid', 'title' => 'Overview', 'link' => 'overview'],
    ['icon' => 'box', 'title' => 'Games', 'link' => 'games',
        'controller' => 'App\\Controllers\\GameController', 'count' => 12],
    ['icon' => 'trophy', 'title' => 'Leaderboards', 'link' => 'leaderboards',
        'permission' => 'FDK_LEADERBOARDS_VIEW', 'alert' => 3],
]);
```

- `icon`: Lucide icon name (kebab case).
- `icon_color`: optional DaisyUI color token (`primary`, `secondary`, `accent`,
  `neutral`, `error`, `warning`, `success`, `info`) for that entry's icon —
  e.g. a distinct, recognisable colour per area, like friendlyboard's sidebar.
  Unset (or any other value) falls back to muted (`base-content/60`):

```php
['icon' => 'gamepad-2', 'title' => 'Games', 'link' => 'games', 'icon_color' => 'primary'],
```

- `controller` / `permission`: same gating as `FrontdeskNavigation`'s entries
  (controller's `canView()`, permission code or list, any of them).
- `count` / `alert`: shorthands for one indicator each (`count` → a muted
  `plain` indicator, `alert` → a red `error` indicator); the full form:

```php
['icon' => 'box', 'title' => 'Games', 'link' => 'games',
    'indicators' => [['value' => '3', 'variant' => 'error'], ['value' => '12', 'variant' => 'plain']]],
```

`variant` is a DaisyUI color token (`primary`, `secondary`, `accent`,
`neutral`, `error`, `warning`, `success`, `info`) or `plain` (muted text
instead of a pill). A row can combine `count`, `alert` and `indicators`; all of
it is normalised into one `Indicators` list, rendered in order.

- `marker`: optional `['icon' => 'pause', 'title' => 'waiting']`, a quiet icon
  after the title with its meaning as tooltip (e.g. a project that waits).
- `external`: optional bool, opens in a new tab with an external-link icon.

Active-matching is the same rule as `FrontdeskNavigation`'s: `$url === $link`
or `$url` starts with `$link . '/'`. `$url` defaults to the current request's
URL if not given.

### External links

`external: true` marks an entry as leaving the app (e.g. a wiki hosted
elsewhere): it opens in a new tab (`target="_blank" rel="noopener"`) and shows
a small, muted external-link icon after the title — in both
`Includes/FrontdeskSidebarEntry` and `Includes/FrontdeskMobileBarTab`, since
they share the same entry shape:

```php
['icon' => 'book-open', 'title' => 'Wiki', 'link' => '/wiki', 'external' => true],
```

## Sections

`$Sections` is an `ArrayList` of `ArrayData{Title, Link, Icon, Active, Switcher,
Items, Note, Tight, Key}`:

- without `Title`: a plain flat list of its `Items`;
- `Title` without `Link`: a small muted heading above the items;
- `Title` with `Link`: the section's first row, bold, with its own `Icon` and
  marked like an entry when `Active` — e.g. an area with its pinned projects
  below (friendlyboard);
- `Note`: muted text below (e.g. a hint while the section is empty);
- `Tight`: less space after it (groups that belong together);
- `Key`: `data-fdk-section="…"` on the section, for the app's own scripts.

```php
$sections = ArrayList::create([
    ArrayData::create(['Key' => 'views', 'Items' => $mainItems]),
    ArrayData::create(['Title' => 'Kreisarchiv', 'Link' => 'areas/view/3', 'Icon' => 'box',
        'Active' => false, 'Items' => $projects, 'Tight' => true]),
    ArrayData::create(['Note' => 'Pin projects you use often here.']),
]);
```

A section's own `Switcher` (optional, see below) is rendered above its items —
e.g. a "current playspace" switcher sitting above that playspace's own nav
items, nested one level below the sidebar's own primary switcher.

## The area switcher: `FrontdeskSidebarSwitcher`

`View\FrontdeskSidebarSwitcher extends RecordSwitcher` (see
[record-pages.md](record-pages.md) for the base class's `option()`/`searchable()`/
`withAddLink()`) and is **the standard pattern for any "current area,
switchable" control** across the friendly apps: a tenant switcher, a space
switcher, a playspace switcher, a game switcher are all meant to become
instances of this one component (migrating the existing apps onto it is a
separate, later task — this is only the kit-side building block).

```php
use Atwx\SilverstripeFrontdeskKit\View\FrontdeskSidebarSwitcher;

$switcher = FrontdeskSidebarSwitcher::create()
    ->withIcon('box')
    ->option('Alpha playspace', 'playspace/1', true)
    ->option('Beta playspace', 'playspace/2')
    ->withAddLink('playspace/new', 'New playspace')
    ->withManageLink('playspaces', 'Manage playspaces');
```

- `withIcon()` / `Icon()`: optional Lucide icon next to the current title in
  the trigger button. (Named `withIcon()`, not `icon()`, because PHP method
  names are case-insensitive — a setter `icon()` and the getter `Icon()`
  cannot both exist; `withIcon()` also matches `withAddLink()`/`withManageLink()`.)
- `withIconColor()` / `IconColor()`: the same `icon_color` DaisyUI token as
  `FrontdeskSidebarEntries` (see above); unset/unknown falls back to muted.
- `withAddLink()` (inherited): e.g. "New playspace".
- `withMenuLink($link, $title, $icon)` (+ `withMenuTitle()`): links about the
  current area at the top of the menu, above the options, e.g. a space's
  "Settings" and "Team".
- `withManageLink()` / `ManageLink()` / `ManageTitle()`: a second, distinct
  footer link, e.g. "Manage playspaces" / "All playspaces".

Rendered as a full-width ghost button `[Icon] CurrentTitle [Chevron]`, opening
a dropdown with a search box (reusing `data-fdk-switcher-search`, the same
behaviour `RecordSwitcherMenu` uses) once there are enough options, else a
plain option list, else just the static title; a footer section (if `AddLink`
and/or `ManageLink` are set) below it.

As the sidebar's own header (`$Switcher`), it replaces `$Brand`'s text, but a
small fixed `$Icon` (the app's own icon, linking home) still sits to its
left — "top left, next to the icon" is exactly where the switcher goes. There
its title is as large as an app name (18px, semibold, `.fdk-sidebar-head` in
`preset.css`); a section's switcher keeps the menu's size:

```php
$data = ArrayData::create([
    'Icon' => '<img src="/icons/icon.svg" alt="" class="h-7 w-7 shrink-0">',
    'Switcher' => $switcher,     // replaces Brand's text, not Icon
    // 'Brand' => '<a href="/" class="…">…</a>',  // used instead (full logo+text), if Switcher is not set
    'Sections' => $sections,
    …
]);
```

## Trees

A section's `Tree` (`View\FrontdeskSidebarTree`) renders below its items,
optionally on Wunderbaum with drag and drop: see [sidebar-tree.md](sidebar-tree.md).

## Administration tools

`$Tools` (same entry shape as `Items`) + `$ToolsOpen` (bool) render a
collapsible "Administration" block inside the footer's member menu, open by
default when `$ToolsOpen` is true:

```php
$data->Tools = FrontdeskSidebarEntries::entries([
    ['icon' => 'settings', 'title' => 'Settings', 'link' => 'site-config', 'permission' => 'ADMIN'],
], $url);
$data->ToolsOpen = str_starts_with($url, 'site-config');
```

## Footer: avatar and member menu

`$CurrentMember`, `$MemberName` and `$FooterExtra` (raw HTML, extra `<li>`
rows) build the footer dropdown: avatar (`Includes/FrontdeskAvatar`, see
[avatar.md](avatar.md)) + member name, opening to "Administration" (if
`$Tools`), Profile, My settings, `$FooterExtra`, Log out.

## Width

The sidebar's width lives in one place: the CSS custom property
`--fdk-sidebar-width` (default `16rem`), set on `.fdk-sidebar` itself.
Anything else that needs to account for the sidebar's width (e.g. a fixed
element positioned next to it) reads the same variable instead of a
hardcoded value appearing in two places:

```css
@media (min-width: 1024px) {
    .app-offline-pill { left: calc(var(--fdk-sidebar-width) + 1rem); }
}
```

The `<nav class="fdk-sidebar …">` itself is plain markup, compatible with
DaisyUI's `drawer`/`drawer-side` pattern for the mobile toggle — the kit does
not prescribe how a project opens/closes it below `lg`.

## Product name in the switcher

`FrontdeskSidebarSwitcher::withProduct($name, $color = null)` puts the
product's name in small bold letters above the current title, in `$color` (any
CSS colour, default the theme's primary). The whole button next to the mark is
the switcher and exactly as high as the mark (36px): the name on top, the
current title at the bottom.

```php
$switcher = FrontdeskSidebarSwitcher::create()->withProduct('friendlyboard', '#b23674');
```

The mark in the head (in `$Icon` or `$Brand`) is sized by the kit (36px), from
the left edge of the search field and the entries.

## Head extras and search

- `Includes/FrontdeskSidebarHeadExtra`: an empty slot on the right of the
  head, rendered in the sidebar's scope; override it in the app (e.g. a
  notification bell next to the app's name).
- `$Search`: optional `ArrayData{Action, Placeholder, Label, Hidden}`, a search
  field below the head ([`Includes/FrontdeskSearchField`](search-field.md), GET,
  parameter `q`); `Hidden`: an `ArrayList` of `{Name, Value}`, more parameters
  (e.g. the space searched in).
- `$Notifications`: optional `ArrayData{Link, Count, Active}`, the bell with the
  unread count (`Includes/FrontdeskNotificationBell`) right of the search
  field, or in the head without one. The phone header shows it too
  (`Notifications=` on `Includes/FrontdeskMobileHeader`; the app shell does
  that by itself).
- `Includes/FrontdeskSidebarSearchExtra`: an empty slot on the right of that
  search field, in the sidebar's scope (e.g. a notification bell, which leaves
  the head's room to the app's name or the switcher).
- `$PreferencesLink`: the member's settings page in the member menu; without
  it there is no such entry.

## Phones: the mobile header

Below `lg` the sidebar sits in a drawer; `Includes/FrontdeskMobileHeader` is
the bar at the top that opens it — menu button, the app's mark, a title —
sticky, hidden from `lg` up and in focus mode. Its height (4rem) is what
`--fdk-topbar` reserves, so the [Topbar](topbar.md) sticks right below it.

```html
<div class="drawer lg:drawer-open">
    <input id="app-drawer" type="checkbox" class="drawer-toggle">
    <div class="drawer-content flex flex-col min-h-screen min-w-0">
        <% include Atwx\SilverstripeFrontdeskKit\Includes\FrontdeskMobileHeader DrawerId='app-drawer', Logo='/icons/icon.svg', HeaderTitle=$CurrentArea.Title, AppName='myapp' %>
        …
```

- `DrawerId`: id of the drawer's checkbox (default `fdk-drawer`).
- `Logo`: URL of the app's mark; `HeaderTitle`: e.g. the current area, `AppName`
  when that is empty.
- Extras on the right (a notification bell, say): override the empty
  `Includes/FrontdeskMobileHeaderExtra` in the app.

## Overriding

`Includes/FrontdeskSidebar`, `Includes/FrontdeskSidebarEntry` and
`Includes/FrontdeskSidebarSwitcher` are templates like any other; a project
overrides them the same way as `Includes/FrontdeskHeader`
(see [navigation.md](navigation.md)).
