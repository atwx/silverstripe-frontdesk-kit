# Statusbar

`Includes/FrontdeskStatusbar` is a thin bar fixed to the bottom of the
viewport. **This is scaffolding for a future feature — nothing in the kit or
any consuming app renders content into it yet.** It exists now for API
consistency with [topbar.md](topbar.md) (same `create()`/`data()` builder
shape) so a later feature (e.g. a connection/sync status indicator) has
somewhere to plug in without another round of kit changes.

```html
<% include Atwx\SilverstripeFrontdeskKit\Includes\FrontdeskStatusbar %>
```

```php
use Atwx\SilverstripeFrontdeskKit\View\FrontdeskStatusbar;

$data->Statusbar = FrontdeskStatusbar::create()
    ->content('<span class="text-sm">Connected</span>')
    ->data();
```

- `create()`: static constructor.
- `content($html)`: raw HTML content of the bar.
- `data()`: assembles the `ArrayData` the template reads (`$Content`).

With no content, the bar renders an empty `<footer>` and stays hidden
(`preset.css` only shows `.fdk-statusbar` once it is not empty). Its height is
reserved via `--fdk-statusbar-height` (analogous to `--fdk-topbar`, see
[topbar.md](topbar.md)); `.fdk-focus .fdk-statusbar { display: none; }` hides
it in the topbar's focus mode, same as the sidebar and mobile bar.

## Overriding

`Includes/FrontdeskStatusbar` is a template like any other; override it the
same way as `Includes/FrontdeskHeader` (see [navigation.md](navigation.md)).
