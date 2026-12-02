# Search field

`Includes/FrontdeskSearchField` is a search field with a magnifier, sent as a
GET form — in the sidebar (see [sidebar.md](sidebar.md)), on a search page, in
a header. Its parameters all start with `Search`, so one left out never picks
up a field of the page around it (like `$Title` would).

```html
<% include Atwx\SilverstripeFrontdeskKit\Includes\FrontdeskSearchField SearchAction='suche', SearchValue=$Query, SearchPlaceholder='Number, #tag or text …', SearchSize='md', SearchAutofocus=1 %>
```

- `SearchAction` (required): where the form goes.
- `SearchName`: the parameter, default `q`.
- `SearchValue`: what is searched for now (e.g. on the results page).
- `SearchPlaceholder`, `SearchLabel` (the field's `aria-label`, default: the
  placeholder).
- `SearchSize`: `sm` (default) or `md`.
- `SearchAutofocus`: focus the field when the page loads.
- `SearchClass`: classes on the form, e.g. `flex-1 min-w-0` in a row.

For filtering what is already on the page (no request), see the topbar's
`filter()` ([topbar.md](topbar.md)); for the global search over all lists, the
search overlay ([search.md](search.md)).
