# Theme (light, dark, like the system)

The kit's CSS brings DaisyUI's `light` and `dark` themes. Which one a page
shows follows the system, unless the person picked one; the choice is kept in
the browser (`localStorage`, key `fdk-theme`).

## Page

In `<head>`, before the stylesheets, so dark mode does not flash white:

```html
<html lang="de" data-theme="light">
<head>
    <% include Atwx\SilverstripeFrontdeskKit\Includes\FrontdeskThemeScript %>
```

An app that kept the choice under a key of its own before takes it over once
(the old key is removed afterwards):

```html
<% include Atwx\SilverstripeFrontdeskKit\Includes\FrontdeskThemeScript LegacyKey='fp-theme' %>
```

## Toggle

The kit's preferences page (`/preferences`, "My settings" in the member menu
of the app shell and of the header, `FrontdeskController.preferences_link`)
has it. Elsewhere, three buttons — like the system, light, dark — with the
current one marked:

```html
<% include Atwx\SilverstripeFrontdeskKit\Includes\FrontdeskThemeToggle %>
```

`frontdesk.js` wires up every element with `data-theme-choice="system|light|dark"`
(also ones loaded later by htmx), applies the choice at once, says "Saved."
as a [toast](toasts.md) and follows system changes live while "like the
system" is chosen. Own controls can call `window.fdkSetTheme('dark')`.

With a Content-Security-Policy without `'unsafe-inline'`, allow the script by
its hash: [csp.md](csp.md).
