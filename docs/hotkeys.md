# Keyboard shortcuts

Single keys (`n`), sequences (`g p`: first g, then p within a second) and
combinations (`mod+k`; `mod` is Cmd on a Mac, Ctrl elsewhere). `?` shows the
keys that work on the page right now, `/` opens the
[global search](search.md), or without it puts the cursor into the sidebar's
search field.

## Page

`FrontdeskAppShell` and `FrontdeskHeader` contain the list of keys. An app
with its own layout places it once per page, e.g. before `</body>`:

```html
<% include Atwx\SilverstripeFrontdeskKit\Includes\FrontdeskHotkeys %>
```

Without it `?` does nothing; the other keys still work.

## Keys on elements

Most keys belong to something on the page anyway. Mark it:

```html
<button data-fdk-hotkey="n" data-fdk-hotkey-label="Neue Aufgabe" …>+</button>
<a href="projekte" data-fdk-hotkey="g p">Projekte</a>
<input type="search" data-fdk-hotkey="f" data-fdk-hotkey-label="Liste filtern">
```

- **Effect:** a button or link is clicked (htmx attributes work as with the
  mouse), a field gets the focus, a select also opens its list.
- **Alternatives:** separated by commas, `data-fdk-hotkey="n, c"`.
- **List of keys:** the label is `data-fdk-hotkey-label`, else `aria-label`,
  `title` or the text. The group is `data-fdk-hotkey-group`, else that of the
  scope (below), else "General".
- **When:** only while the element is usable: not inside `[hidden]`, `[inert]`
  or a closed `<dialog>`, not disabled. Of two copies (sidebar and mobile bar)
  the visible one is used. An element in a closed `<details>` menu still works.
- **Nothing to set up:** the page is read when a key is pressed, so content
  swapped in by htmx works right away, and what is not rendered (no permission)
  has no key.
- Single-key bindings get `aria-keyshortcuts`.

## Keys for the navigation

Entries of `main_navigation` / `secondary_navigation` and rows of
`FrontdeskSidebarEntries::entries()` (sidebar, mobile bar) take a `hotkey`;
the entry's title is its label in the list:

```yaml
Atwx\SilverstripeFrontdeskKit\Controller\FrontdeskController:
  main_navigation:
    students:
      title: 'Schüler'
      segment: 'students'
      hotkey: 'g s'
```

```php
FrontdeskSidebarEntries::entries([
    ['icon' => 'inbox', 'title' => 'Inbox', 'link' => 'inbox', 'hotkey' => 'g i'],
]);
```

"g" for "go to", then a letter, keeps the single keys free for actions. The
two or three places used most can take digits (`1`, `2`, `3`, in the order of
the sidebar): one key, and the same in every language.

## Scopes

A drawer, panel or detail area marks itself as a scope. While it is visible,
its keys win over global keys on the same key:

```html
<aside id="app-panel" data-fdk-hotkey-scope="task" data-fdk-hotkey-group="Aufgabe">
    <button data-fdk-hotkey="e">Bearbeiten</button>
    <button data-fdk-hotkey="x">Erledigt</button>
</aside>
```

Of several visible scopes, the one with the focus wins, then the innermost.
An open **modal dialog** (`showModal()`) is a layer of its own: only the keys
inside it work, global keys pause.

## Keys from scripts

For actions without an element:

```js
const off = window.fdkHotkeys.register({
    keys: 'j',                      // like data-fdk-hotkey: 'g p', 'n, c', 'mod+k'
    label: 'Nächste Zeile',
    group: 'Liste',
    scope: 'list',                  // name of a data-fdk-hotkey-scope; global without
    when: () => !!document.querySelector('#list'),   // optional
    input: false,                   // true: also while typing in a field
    handler: (event) => { … },
});
off();                              // removes it again
```

`window.fdkHotkeys.list()` returns the keys that work right now,
`window.fdkHotkeys.help()` opens the list, `window.fdkHotkeys.setEnabled(false)`
switches them off in this browser.

## Rules

- **Not while typing:** nothing fires in text fields, `textarea`, `select` (also in its open list) and
  `contenteditable` (rich editors) or during IME composition, except keys
  registered with `input: true` or elements with `data-fdk-hotkey-input`. Use
  that only for combinations such as `mod+k`.
- **The page's own handlers win:** a `keydown` handler on `document` that calls
  `preventDefault()` keeps the key.
- **Characters, not key positions:** `?` and `/` work on German keyboards
  (Shift+ß, Shift+7); AltGr only chooses a character. `n` and `N` (Shift+n)
  are different keys, Caps Lock does not matter.
- **No prefixes:** a key that is also the start of a sequence fires right away
  (`g` would block `g p`). Avoid browser combinations (`mod+n`, `mod+t`,
  `mod+w`, `mod+l`).
- Key names: `enter`, `esc`, `space`, `tab`, `up`/`down`/`left`/`right`,
  `comma`, `plus`; modifiers `ctrl`, `alt`, `shift`, `meta`/`cmd`, `mod`.
- Escape is not a shortcut of this module: dialogs, menus and panels close
  themselves; Escape only cancels a started sequence.

## Switching off

Single-character keys must be possible to switch off (WCAG 2.1.4). The kit's
preferences page has a switch "Use keyboard shortcuts"; it is applied at once
and kept in this browser (localStorage `fdk-hotkeys`), like the colours. An
app with its own preferences page includes it:

```html
<% include Atwx\SilverstripeFrontdeskKit\Includes\FrontdeskHotkeysToggle %>
```

`data-fdk-hotkeys="off"` on `<html>` or `<body>` switches all keys off for a
page.
