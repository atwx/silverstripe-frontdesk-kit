# Changelog

Releases of atwx/silverstripe-frontdesk-kit. While the kit is 0.x, a new minor
version may break; a patch version only fixes (see README, "Versions and
releases").

## 0.9.5 – 2026-12-17

- `ContextFilter`: the context a list is opened for (e.g. `?pick=<ID>`, records
  picked for another one). Applied like a filter, but without field, chip and
  count; the filter form, views, chips and "Clear filters" keep it.
- `FilterPanelOpen()`: override to open the filter panel without active filters.

## 0.9.4 – 2026-12-16

- Tenants: config `TenantSwitch.create_roles` (none set: `[owner]`), the roles that
  may create tenants and manage those where they have one of them, and
  `TenantSwitch.creator_role` (default `owner`), the creator's role in a new
  tenant (e.g. `[admin]` / `admin` where owners run a tenant but do not create
  new ones). Without configuration nothing changes.

## 0.9.3 – 2026-12-12

- German: "Anwenden" instead of "Übernehmen" for applying columns and dates
  ("Übernehmen" also means taking over a task); delete confirmation "Diesen
  Eintrag löschen?" instead of the formal "Sind Sie sicher, …".
- Row actions use the same "⋯" as the record header (was "···").

## 0.9.2 – 2026-12-11

- Record view "tabs": status and header actions aligned on the baseline of their
  text (the buttons sat lower than the status line).

## 0.9.1 – 2026-12-11

- Security: `FrontdeskController` checks `canView()` before an action runs
  (`handleAction()`), not only afterwards in `handleRequest()`. Until now an
  action ran for anybody and only its response was replaced by the login
  redirect, so actions that send their output themselves (PDF or file streams)
  or change data were public (seen in itaw-db: participant PDFs and a ZIP of
  class lists). Apps whose `canView()` opens single actions via `getAction()`
  keep working: the action is set before the check.

## 0.9.0 – 2026-12-11

- Header (`Includes/FrontdeskHeader`): "My settings" in the user menu, linking to
  the kit's preferences page with the light/dark/system toggle. Config
  `FrontdeskController.preferences_link` (default `preferences`, empty: no
  entry). Apps with the header should also include
  `Includes/FrontdeskThemeScript` in `<head>` (`docs/theme.md`), otherwise the
  choice is applied only after the page has loaded.
- `main` aliased as `0.9.x-dev`.

## 0.8.1 – 2026-12-11

- Record view "tabs": the header actions (back, more) sit on the right beside the
  status instead of in their own row below the header (wrapper
  `.fdk-record-header-end`).

## 0.8.0 – 2026-12-11

- Sidebar tree: an `event` action with `icon` runs on a right click on a row's
  icon (e.g. an icon picker); the `fdk-tree:action` detail has `x`, `y` and
  `update({icon, version, title})` to change the row afterwards.

## 0.7.0 – 2026-12-10

- Sidebar tree: rows take an optional `icon` (CSS class `fdk-tree-icon-<name>`,
  shipped: `database`), shown before the title in Wunderbaum and in the plain
  list (`docs/sidebar-tree.md`).

## 0.6.0 – 2026-12-08

- Keyboard shortcuts (`docs/hotkeys.md`): `data-fdk-hotkey` on buttons, links and
  fields, sequences (`g p`), scopes for panels and dialogs,
  `window.fdkHotkeys.register()`, list of keys with `?`
  (`Includes/FrontdeskHotkeys`, part of the app shell and the header). `/` for
  the search now goes through it and, without the search overlay, focuses the
  sidebar's search field. A select with a key opens its list; keys do not
  fire in an open select list (Chrome's customisable select).
- Navigation entries (`main_navigation`, `FrontdeskSidebarEntries::entries()`)
  take a `hotkey` (e.g. `g i`); sidebar, mobile bar and header render it.
- Preferences: switch "Use keyboard shortcuts", kept in this browser
  (`Includes/FrontdeskHotkeysToggle` for apps with their own page).

## 0.5.0 – 2026-12-08

- Icons `send`, `contact` and `clipboard-pen` (mailings, contacts, sign-up
  forms) bundled.

- Password fields (ConfirmedPasswordField): an eye button shows the password,
  the confirmation input is hidden and filled from the password input (without
  JavaScript both stay), and "Generate a secure password" writes the password
  visibly into the input instead of a separate box.

- Config `FrontdeskController.logo_title`: a text next to the logo in the header
  and on the log in page (class `fdk-header-logo-title`).

- Config `FrontdeskController.user_menu_admin_links` (default true): false hides
  Users, Groups and Settings in the user menu, e.g. when an admin submenu of
  `main_navigation` shows them.

## 0.4.0 – 2026-12-05

- **Breaking:** the app switcher brings no apps, suite title or logos any more
  (the friendly apps moved to `atwx/silverstripe-friendly`); `client/suite/` is
  gone. A logo is now a module resource (`vendor/module:path`), a path below the
  web root or a URL; a bare file name no longer means one of the kit's logos.
  Without a suite logo the switcher's button shows a grid icon.
- Tenancy stays opt-in: no "Class Tenant not found" without silverstripe-tenancy.
- Lists on phones: cells that only show an image (thumbnails) or an icon are no longer hidden as empty.
- Lists on phones: cells with mixed content (a link, line breaks, text) stay one block next to their label instead of falling apart into columns.

## 0.3.0 – 2026-12-03

- App switcher: filter per person, friendlyteam entry, suite logos on the login page.

## 0.2.0 – 2026-12-03

Everything from 2026-11-20 to 2026-12-03, among it:

- App shell from config (sidebar from `main_navigation`, top bar), suite
  components (sidebar, switcher, search field, avatar, toasts, theme toggle,
  mobile header, notification bell), sidebar tree on Wunderbaum.
- Tenants (with atwx/silverstripe-tenancy): tenant menu, switching, management
  at `mandanten` with deleting a tenant (`TenantEraser`); saved views, reports
  and exports stay in the tenant they were saved in (`TenantSavedSettingsExtension`).
- Lists: weighted search (`SearchDefinition`), filter panel with chips, views as
  tabs, reports (`ListView::report()`, `/reports`), saved exports, group counts
  by relations, actions at sub-lists.
- Records: layout "cards and tabs" (`RecordPages::layout('tabs')`, `RecordCard`),
  editing cards in the modal, history page (`timeline_page`), "⋯" menu.
- Forms: radio and checkbox groups as fieldset/legend, section headings,
  "Generate a secure password" on password fields.
- Security pages: one divider for further login options; no access while
  logged in shows a 403 page instead of the login form.
- Opt-in view transitions and page-only scrolling.

New database tables and fields: run `dev/build`.

## 0.1.0 – 2026-11-19

State of `main` as used by friendlydesk (8abb277, "wide tables").
