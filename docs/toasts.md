# Toasts

Short messages at the bottom right of the screen ("Saved.", "Discarded –
Undo", "Added – View task"). They stack (a new one comes in at the bottom
and pushes the older ones up). A thin bar along the lower edge shows how
long each one still stays. A message leaves after 4 seconds, or 8 with a
button. While the pointer or the focus is on it, it stays and the bar stops.
When it leaves, it fades and slides out, and the gap closes.

## Page

Place the container once per page, e.g. right before `</body>`:

```html
<% include Atwx\SilverstripeFrontdeskKit\Includes\FrontdeskToasts %>
```

To let `open()` buttons load a panel into an element on the page (a detail
drawer, say) instead of following the link, name its selector:

```html
<% include Atwx\SilverstripeFrontdeskKit\Includes\FrontdeskToasts PanelTarget='#app-panel' %>
```

`frontdesk.js` picks the container up on load. On phones and tablets the
messages sit above the [MobileBar](mobilebar.md) if the page has one.

## Server

```php
use Atwx\SilverstripeFrontdeskKit\View\FrontdeskToast;

FrontdeskToast::add('Saved.');
FrontdeskToast::add('Task discarded.', FrontdeskToast::undo($this->Link('restore'), ['ID' => $task->ID]));
FrontdeskToast::add('Task added.', FrontdeskToast::open('View task', $task->Link(), $task->Link('panel')));
```

- `add($text, $action = null, $type = 'success')`: queues a message in the
  session. `'error'` and `'info'` mark it with a coloured edge and bar; at most
  the last 10 messages wait.
- `undo($url, $values = [])`: a button "Undo" that POSTs `$values` to `$url`
  (via htmx, without swapping anything).
- `open($label, $url, $panel = null, $target = null)`: a button that goes to
  `$url`. If `$panel` is set and the page has an element matching `$target`
  (default: `PanelTarget` of the include), it loads `$panel` into that element
  instead. Ctrl/Cmd/Shift-click always follows `$url`.

Delivery needs no code in the app:

- **Full page:** the queued messages go into `data-toasts` of `#fdk-toasts`
  (template global `$FrontdeskToasts`) and show up after loading.
- **HTMX request:** `FrontdeskToastMiddleware` (registered in
  `_config/toasts.yml`) puts them into the answer's `HX-Trigger` header as event
  `fdk-toast`, merged with any triggers already set. Answers that lead
  elsewhere (redirect, `HX-Redirect`, `HX-Refresh`, `HX-Location`) keep them
  for the next page.

## Standard save and delete

`FrontdeskController`'s own `save`, `savecontinue` and `delete` queue a toast
like „Leaderboard „Highscore“ angelegt.“ / „… gespeichert.“ / „… gelöscht.“
(record type and title). Switch it off per controller with
`record_toasts: false`, or override `recordToast($record, $event)` for other
wording.

## Flash messages as toasts

Messages of `flash()` (results of record actions, saved exports …) normally
show once as a banner (`Includes/FlashMessage`) in the kit's layouts. Apps
whose layouts leave the banner out set

```yaml
Atwx\SilverstripeFrontdeskKit\Controller\FrontdeskController:
  flash_as_toast: true
```

and get them as toasts instead: errors marked red, the first link of an
`ActionResult` as the button.

## Browser

For changes the page's own scripts make:

```js
window.fdkToast('Copied.')
window.fdkToast('Removed.', { label: 'Undo', post: '/things/restore', values: { ID: 5 } })
window.fdkToast('Could not save.', null, 'error')
window.fdkToastSaved() // "Saved." in the page's language
```

`window.fdkToastsFromResponse(response)` shows the toasts a `fetch()` answer
carries in its `HX-Trigger` header (for requests made without htmx).

## Styling

Classes: `.fdk-toasts` (container), `.fdk-toast` (one message, with
`.fdk-toast-enter` / `.fdk-toast-leave` / `.fdk-toast-paused` states and
`.fdk-toast-error` / `.fdk-toast-info` marks),
`.fdk-toast-box` (the DaisyUI `alert`), `.fdk-toast-progress` (the bar, in
`--color-primary`). With `prefers-reduced-motion` messages only fade, without
sliding.
