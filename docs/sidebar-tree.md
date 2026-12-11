# Tree in the sidebar

`View\FrontdeskSidebarTree` puts a tree into a section of the
[sidebar](sidebar.md), e.g. the pages of a space in friendlybase: as the
section's `Tree`, below its items.

```php
use Atwx\SilverstripeFrontdeskKit\View\FrontdeskSidebarTree;

$tree = FrontdeskSidebarTree::create($rows)
    ->withAddLink('s/handbuch/new', 'Neue Seite', 'data-fb-modal');

$sections->push(ArrayData::create(['Title' => 'Seiten', 'Tree' => $tree]));
```

Rows: `id`, `title`, `link`, `current`, `version`, `icon`, `children` (rows
again); `ArrayData`/`ArrayList` with the same fields (`Title`, `Link`, … ) work
too.

`icon` (optional) puts a small icon before the title, e.g. `database` for a
page that is a database. It names the CSS class `fdk-tree-icon-<name>` in
`client/src/css/tree.css` (Lucide outlines as masks, drawn in the text colour);
the kit ships `database`. An app adds more in its own CSS:

```css
.fdk-tree-icon-folder { --fdk-tree-icon: url("data:image/svg+xml,…"); }
```

Rows without `icon` show none, as before.

An `event` action with the option `icon` (`['editable' => true, 'icon' => true]`)
also runs on a right click on a row's icon, without the menu, e.g. for the
app's own icon picker. Its `fdk-tree:action` detail carries `x`/`y` (where to
open it) and `update({icon, version})` to change the row once the app saved the
new icon.

## Without JavaScript

`Includes/FrontdeskSidebarTree` renders nested entries like the sidebar's
own, open down to the current node (`<details open>`), the current one marked.
`withAddLink($link, $title, $attribute)` adds a link below the tree; the
optional bare attribute is for the app's scripts (e.g. a dialog).

## Wunderbaum

`withWunderbaum()` or `editable()` make the browser put
[Wunderbaum](https://github.com/mar10/wunderbaum) in place of the list
(`client/dist/frontdesk-tree.js` and `.css`, loaded only by pages with such a
tree; the list stays the fallback): keyboard navigation and quick search, a
click opens the node's link.

```php
$tree->editable($canEdit, $securityID)   // drag and drop, renaming, the editable actions
    ->withRootID($rootID)                // parent for drops at the top level (0: none)
    ->withAction('open', 'Öffnen')
    ->withAction('event', 'Unterseite anlegen', 'new', ['editable' => true])
    ->withAction('rename', 'Umbenennen')
    ->withAction('link', 'Verschieben …', 'move', ['editable' => true])
    ->withAction('post', 'Archivieren', 'archive', [
        'editable' => true, 'danger' => true, 'remove' => true,
        'confirm' => '„{title}“ und alle Unterseiten archivieren?',
    ]);
```

The server side: every change is a POST to the node's link plus an action,
with `SecurityID` (and the header `X-SecurityID`), answered with JSON:

| Change | POST | Fields | Answer |
|---|---|---|---|
| Drag and drop | `<link>/move` | `ParentID`, `Position` (0-based, empty: last), `BaseVersion` | `{version, link}` |
| Renaming (F2, double click) | `<link>/rename` | `Title`, `BaseVersion` | `{version, link}` |
| Action `post` | `<link>/<action>` | `BaseVersion` | `{redirect}` (with `remove`) |

An error answers with a status ≥ 400 and `{error: "…"}`, shown as a toast.
The server checks permissions; `editable()` only decides what the browser
offers.

Context menu (right click, context menu key, Shift+F10), in the order added:

- `open`: the node's link; `rename`: edit in place; `link`: `<link>/<action>`.
- `event`: dispatches `fdk-tree:action` on the tree (bubbling, `detail:
  {node, action, url}`); unless a listener calls `preventDefault()`, the URL
  opens like a link. E.g. an app's own dialog:

```js
document.addEventListener('fdk-tree:action', (e) => {
    if (e.detail.action === 'new') {
        e.preventDefault();
        openModal(e.detail.url);
    }
});
```

- `post`: see above; `confirm` asks first (`{title}` is the node's), `remove`
  takes the node from the tree, or goes to the answer's `redirect` when the
  current page is in that subtree; without `remove` the page reloads.

Options: `editable` (only in editable trees; `rename` always), `danger` (red).
`window.fdkInitTrees(root)` sets up trees an app's own script added (htmx
swaps do it themselves).
