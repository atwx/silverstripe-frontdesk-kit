# silverstripe-frontdesk-kit

A modern CRUD frontend toolkit for Silverstripe 6, built on **Tailwind CSS + DaisyUI + HTMX + Alpine.js + Chart.js**.

Rather than rigid table columns from `$summary_fields` and FieldList blobs for filters, you define columns, filters, and row actions cleanly in the controller — inspired by Laravel Backpack and Django Admin.

## Requirements

- PHP ^8.4
- Silverstripe Framework ^6
- Composer

## Installation

```bash
composer require atwx/silverstripe-frontdesk-kit:^0.3
```

### Versions and releases

The kit is used by many projects, so projects require a release, never a
branch: `"atwx/silverstripe-frontdesk-kit": "^0.4"`. A project's `main` never
has `dev-main` or another `dev-…` constraint for an atwx module.

- While the kit is 0.x, the minor version may break (0.2 → 0.3: new features,
  changed behaviour or markup), the patch version only fixes (0.2.0 → 0.2.1).
  A project with `^0.2` gets fixes from `composer update`, never a new minor.
- Working on the kit for a project: a branch (`dev-my-feature`) is fine while
  developing. Before the project is deployed, merge into `main`, tag a release
  (fix: next patch, otherwise next minor), add it to `CHANGELOG.md` and require
  that release in the project.
- `main` is aliased as the current minor (`extra.branch-alias`), so modules
  that require `^0.2` still resolve in projects that are on `dev-main` until
  they move to a release. Raise the alias together with a new minor.

Expose assets and flush Silverstripe:

```bash
composer install
vendor/bin/sake dev/build flush=1
```

## Quick Start

See **[docs/quickstart.md](docs/quickstart.md)** for a step-by-step guide to setting up a new project.

## Documentation

| Document | Contents |
|---|---|
| [docs/quickstart.md](docs/quickstart.md) | New project setup, first controller |
| [docs/columns.md](docs/columns.md) | Defining columns, links, formatting, export |
| [docs/filters.md](docs/filters.md) | TextFilter, SelectFilter, DateRangeFilter |
| [docs/row-actions.md](docs/row-actions.md) | Row actions, HTMX actions, conditional visibility |
| [docs/sub-controllers.md](docs/sub-controllers.md) | Child lists of a record: inline sublists or tabs |
| [docs/record-pages.md](docs/record-pages.md) | Record view split into pages (sub views) with sidebar, header, page-wise editing |
| [docs/list-views.md](docs/list-views.md) | Views of a list (in code and saved by members), optional and export-only columns |
| [docs/search.md](docs/search.md) | Weighted list search with search areas, list toolbar with filter panel, global search overlay (HTML/JSON, replaceable templates) |
| [docs/recent-views.md](docs/recent-views.md) | Recently viewed records per member: list view and start page block |
| [docs/files.md](docs/files.md) | File uploads into has_one File relations, protected storage and download |
| [docs/catalogs.md](docs/catalogs.md) | Catalogs maintained by admins: single and multiple choice, inactive entries, filters, import |
| [docs/navigation.md](docs/navigation.md) | Header with burger menu, badges and secondary navigation; login, MFA and error pages; phones |
| [docs/sidebar.md](docs/sidebar.md) | Vertical navigation shell, generic indicators, the standard area switcher, tools and footer |
| [docs/topbar.md](docs/topbar.md) | Sticky title/view-switch/search bar, fullscreen focus mode |
| [docs/avatar.md](docs/avatar.md) | Member avatar extension: uploaded image, Gravatar, initials fallback |
| [docs/mobilebar.md](docs/mobilebar.md) | Bottom tab bar for phones/tablets |
| [docs/statusbar.md](docs/statusbar.md) | Bottom status bar (scaffold for a future feature) |
| [docs/toasts.md](docs/toasts.md) | Messages at the bottom right with countdown bar, undo/open buttons, HTMX trigger |
| [docs/theme.md](docs/theme.md) | Light/dark/system toggle, no white flash before the first paint |
| [docs/hotkeys.md](docs/hotkeys.md) | Keyboard shortcuts: keys on elements, sequences, scopes, "?" list |
| [docs/search-field.md](docs/search-field.md) | Reusable search field with magnifier (GET form) |
| [docs/app-switcher.md](docs/app-switcher.md) | Sidebar foot: member menu and the suite's app switcher |
| [docs/app-shell.md](docs/app-shell.md) | The whole app frame (sidebar, top bar, phone header and bar) from config and main_navigation |
| [docs/tenants.md](docs/tenants.md) | Tenant menu at the top left and managing tenants (with atwx/silverstripe-tenancy) |
| [docs/templates.md](docs/templates.md) | Overriding templates, HTMX partial rendering |
| [docs/charts.md](docs/charts.md) | Declarative Chart.js rendering via `Chart` include |
| [docs/frontend.md](docs/frontend.md) | Building CSS/JS, theming via CSS custom properties |

## Overview

```php
class ContactManageController extends FrontdeskController
{
    private static $managed_model = Contact::class;
    private static $url_segment = 'contacts';
    private static $title = 'Contacts';

    protected function defineColumns(): ColumnCollection
    {
        return ColumnCollection::fromSummaryFields(Contact::class)
            ->make('Title', 'Name')->link('view/{ID}')->end()
            ->make('Company', 'Company')->end();
    }

    protected function defineFilters(): FilterCollection
    {
        return FilterCollection::create()
            ->add(TextFilter::create('Query', 'Search')
                ->apply(fn($list, $v) => $list->filterAny([
                    'FirstName:PartialMatch' => $v,
                    'Surname:PartialMatch'   => $v,
                ])));
    }

    protected function formFields(FieldList $fields): FieldList
    {
        $fields->removeByName('InternalNote');
        return $fields;
    }
}
```

## Charts

Chart.js is bundled. Render any Chart.js config declaratively:

```ss
<% include Atwx\SilverstripeFrontdeskKit\Includes\Chart
    ChartTitle='Revenue (12 months)',
    ChartHeight='360px',
    ChartConfigJson=$RevenueChartJson %>
```

Expose a JSON method on the controller:

```php
public function RevenueChartJson(): string
{
    return json_encode([
        'type' => 'line',
        'data' => ['labels' => $labels, 'datasets' => [...]],
        'options' => ['responsive' => true, 'maintainAspectRatio' => false],
    ]);
}
```

The bundled JS picks up every `[data-fdk-chart]` canvas on page load and after HTMX swaps.

## Form Field Styling

DaisyUI utility classes (`input`, `select`, `textarea`, `checkbox`, `btn`) are applied automatically to any form field rendered inside a `FrontdeskController` or `Security` controller context — the CMS admin is left untouched.

## Frontend Build

The kit ships a **prebuilt** `client/dist/frontdesk.css` + `frontdesk.js`, so
consuming projects work without Node.js. There are two ways to consume the CSS —
see **[docs/frontend.md](docs/frontend.md)** for details.

**1. Prebuilt stylesheet** (no build step) — load it directly, as
`FrontdeskController.ss` does:

```html
<link rel="stylesheet" href="$resourceURL('atwx/silverstripe-frontdesk-kit:client/dist/frontdesk.css')">
```

**2. Single Tailwind build** (recommended when your app already builds its own
CSS) — *don't* also load `frontdesk.css`; that creates a second DaisyUI runtime
that can override the kit's component styles. Instead import the kit's **preset**
into your own Tailwind entry so the whole page comes from one build:

```css
/* app/client/src/css/tailwind.css */
@import "tailwindcss";
@import "@fdk/preset.css";            /* daisyUI config + kit @source globs + .fdk-* */

@source "../../../templates/**/*.ss"; /* your own templates */
@source "../../../src/**/*.php";
```

Map the `@fdk` alias to the kit's CSS dir. With `@tailwindcss/vite` the alias
replacement **must be absolute**:

```js
// vite.config.js
import { fileURLToPath, URL } from 'node:url'
// …
resolve: {
  alias: [{
    find: '@fdk',
    replacement: fileURLToPath(new URL(
      './vendor/atwx/silverstripe-frontdesk-kit/client/src/css', import.meta.url)),
  }],
},
```

Then drop the `frontdesk.css` `<link>` (keep the `frontdesk.js` `<script>`).

Rebuilding the prebuilt files:

```bash
cd vendor/atwx/silverstripe-frontdesk-kit
yarn install
yarn build
```

Theme without rebuilding by overriding DaisyUI v5 tokens **after** the kit styles:

```css
/* In your app CSS */
:root {
    --color-primary:   oklch(45% 0.24 277);  /* primary colour */
    --color-secondary: oklch(58% 0.23 277);  /* secondary colour */
}
```

## Licence

BSD-3-Clause
