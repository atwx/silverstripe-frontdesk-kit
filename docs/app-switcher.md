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

To list only some of the apps for a person (e.g. the ones they may use, as the sign-in knows),
name a class implementing `View\AppSwitcherFilter`; it gets the apps and the key of the current one and
returns the apps to list, in order (it may add apps of its own):

```yaml
Atwx\SilverstripeFrontdeskKit\View\FrontdeskAppSwitcher:
  filter: 'App\Security\SuiteAppsForMember'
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

## On the log in page

The app that is the suite's sign-in can show the logos of all apps above the log in form, to say that
this signs in to the whole suite (`$FrontdeskSuiteLogos`, in the kit's `Security.ss`):

```yaml
Atwx\SilverstripeFrontdeskKit\View\FrontdeskAppSwitcher:
  show_on_login: true
```

All apps of the list are shown there, whatever the `filter` says: nobody is signed in yet.
