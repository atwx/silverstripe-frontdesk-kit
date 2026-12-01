# App shell

The whole frame of an app's pages in one go: on large screens the sidebar on
the left ([sidebar.md](sidebar.md)) and next to it the top bar
([topbar.md](topbar.md)) and the page; on phones the header with the menu
button, the sidebar sliding in and the bar at the bottom
([mobilebar.md](mobilebar.md)); toasts above everything ([toasts.md](toasts.md)).
Built from config and the navigation an app already has, so it needs no PHP
of its own.

## Switching it on

```yaml
Atwx\SilverstripeFrontdeskKit\View\FrontdeskShell:
  enabled: true
  app_name: 'friendlymaps'
  logo: '/favicon.svg'
  product_color: '#639622'       # e.g. the name above a head switcher
  preferences_link: 'preferences' # the member's settings page ('' for none); the kit's has the theme
  profile_link: 'profile'        # "Profile" in the member menu (default: the kit's), e.g. an app's own account page
  tenant_switch: true            # tenant menu at the top left (docs/tenants.md)
  guests: true                   # also for visitors who are not logged in (default: false)
  scroll_main: true              # only the page scrolls, the frame stays put (default: false)

Atwx\SilverstripeFrontdeskKit\Controller\FrontdeskController:
  topbar: true                   # title and actions of the kit's pages in the top bar
  flash_as_toast: true           # messages as toasts
```

`Page.ss`:

```html
<body class="fdk-app" hx-headers='{"X-SecurityID": "$SecurityID"}'>
<% if $FrontdeskShell %>
    <% include Atwx\SilverstripeFrontdeskKit\Includes\FrontdeskAppShell PageContent=$Layout %>
<% else %>
    <%-- Log in and public pages: the app's own header, page and footer. --%>
<% end_if %>
<script src="$resourceURL('atwx/silverstripe-frontdesk-kit:client/dist/frontdesk.js')" defer></script>
```

and in `<head>` the theme script ([theme.md](theme.md)) and, for smooth
changes between pages with a frame that stays put, `Includes/FrontdeskViewTransitions`
([view-transitions.md](view-transitions.md)). The page goes in as
`PageContent=$Layout`: Silverstripe fills `$Layout` only in the main template,
not inside an include.

## Only the page scrolls

With `scroll_main: true` the window does not scroll: the column next to the
sidebar is as tall as the window and only the page (`.fdk-main`) scrolls in it.
The top bar, the phone header and the bar at the bottom stay where they are,
and a scroll bar on long pages no longer changes the top bar's width
(`scrollbar-gutter: stable`). On back and forward the page's position comes
back (`frontdesk.js`); printing gets the whole page. Scripts that scroll the
window should scroll `.fdk-main` instead (`scrollIntoView()` works either way).

## Visitors

Without `guests` the shell is only there for members: `$FrontdeskShell` is
null for visitors, and the app renders its own public pages. With
`guests: true` visitors get the same shell (e.g. readers of a shared page): the
entries are filtered by their `controller` / `permission` as usual, there is no
tenant menu, and the foot has "Log in" (back to the page shown, `$LoginLink`)
instead of the member menu. Which pages are public is still the app's call: a
condition next to `$FrontdeskShell` in `Page.ss` keeps landing pages out.

## Navigation

The sidebar's entries are `FrontdeskController.main_navigation`
([navigation.md](navigation.md)), the same config as the horizontal header:
`title`, `segment`/`link`, `icon` (Lucide), `icon_color`, `controller` /
`permission` (shown only to who may), `badge` (primary) and `badge_secondary`
(neutral), `default` (active on the start page). Consecutive entries form one
section; an entry with `children` a section of its own, its title as heading.

- `pinned: true`: the entry goes into the bar at the bottom on phones; without
  any pinned entry the first `mobile_entries` (default 3) do. The others are
  behind "More".
- `secondary_navigation`: "Administration" in the member menu.

## Adding to it

`FrontdeskShell` is extensible: an extension's `updateShell(ArrayData $shell)`
sets more of the sidebar's fields, e.g. a switcher in the head (`Switcher`,
with `withProduct()`), a search field (`Search`), the bell (`Notifications`),
sections with a switcher or a tree ([sidebar-tree.md](sidebar-tree.md)), `FooterExtra`, the phone
header's `HeaderTitle`, or the bar's `CenterAction` / `Trailing`. A wide mark
in `Icon` (e.g. a tenant's own logo) takes the class `fdk-sidebar-mark-wide`:
36px high, up to 6rem wide.

## Top bar of the kit's pages

With `FrontdeskController.topbar: true` the list, detail and edit pages leave
out their own head: the title is the top bar's, and the top bar shows the
page's actions — on lists "New" and "Export", on detail pages the record
actions and "Edit" (`UsesTopbar()`, `TopbarPageActions()`). Record pages with
`defineRecordPages()` and the history keep their own head.
