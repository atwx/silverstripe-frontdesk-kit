# App switcher (the suite)

Next to the member in the sidebar's foot, a button with the suite's mark
(`friendlysuite`) opens a list of the apps upwards: logo, name and a short
description each, the current one marked with a check. Without single sign-on
yet, it only points to the other apps (their site, in a new tab); an app
without a `url` is listed without a link.

Off by default. An app switches it on and names itself:

```yaml
Atwx\SilverstripeFrontdeskKit\View\FrontdeskAppSwitcher:
  enabled: true
  current: friendlyboard
```

The list (`apps`) comes with the kit; change or extend it the same way:

```yaml
Atwx\SilverstripeFrontdeskKit\View\FrontdeskAppSwitcher:
  apps:
    friendlyshop:
      title: 'friendlyshop'
      description: 'Shop for …'
      logo: 'friendlyshop.svg'   # a file in the kit's client/suite/, or a URL
      url: 'https://friendlyshop.eu'
```

`title` and `logo` of the suite itself are config too. The template is
`Includes/FrontdeskAppSwitcher` (scope `$FrontdeskAppSwitcher`, null when off).

## The sidebar's foot

One flat row: the member (avatar, name) opens a compact menu upwards — the
email address, Administration (the `$Tools`), My settings, `$FooterExtra`,
and last Profile with logging out as an icon button beside it, each with a
Lucide icon. `$FooterExtra` rows should
carry one too (`<li><a href="…"><i data-lucide="plane" class="fdk-icon"></i>…</a></li>`).
Both menus open over the foot's width, inside the sidebar; a click outside or
Escape closes them, and only one sidebar menu is open at a time.
