# Avatar

`Includes/FrontdeskAvatar` shows a member's avatar: an uploaded image, else a
Gravatar image, else initials on a hue-derived background — e.g. in the
sidebar's footer (see [sidebar.md](sidebar.md)) and anywhere else a project
wants to show "who".

```html
<% with $CurrentMember %>
<% include Atwx\SilverstripeFrontdeskKit\Includes\FrontdeskAvatar Size='md' %>
<% end_with %>
```

`Size` is one of `xs`/`sm`/`md`/`lg` (default `sm`).

## Opt-in extension

Unlike most of the kit, this is **not** wired up automatically — it is a
`Member` extension a project adds itself:

```yaml
SilverStripe\Security\Member:
  extensions:
    - Atwx\SilverstripeFrontdeskKit\View\MemberAvatarExtension
```

`MemberAvatarExtension` adds:

- `AvatarInitials()`: uppercase first letter of `FirstName` + first letter of
  `Surname`, or the first letter of the email address if there is no
  `FirstName`.
- `AvatarHue()`: a stable hue (`((int) $member->ID * 137) % 360`) for the
  initials placeholder's background.
- `AvatarName()`: the display name used for the avatar's `title`/`aria-label`
  (`FirstName Surname`, falling back to the email address).
- `AvatarImageURL()`: the uploaded `Avatar` image (added as a `has_one` by
  this extension), thumbnailed to `avatar_size` (config, default `96`); else a
  Gravatar image built from `GravatarEmail` (a field this extension adds, for
  people whose Gravatar is registered under another address) falling back to
  `Email`; else `null`, in which case the template falls back to showing the
  initials. The uploaded image is published with the member (`owns`).

```yaml
Atwx\SilverstripeFrontdeskKit\View\MemberAvatarExtension:
  avatar_size: 128
```

A member without a usable email address (empty, or not a syntactically valid
address — e.g. a bare username with no `@`) never gets a Gravatar URL built at
all: `AvatarImageURL()` validates the address with `filter_var(…,
FILTER_VALIDATE_EMAIL)` first and returns `null` immediately if it fails,
so the template cleanly shows the initials placeholder instead of a broken
Gravatar request.

## CSS

`.fdk-avatar` + size variants (`.fdk-avatar-xs/-sm/-md/-lg`, including
dark-theme `oklch` color overrides) are in `preset.css`; the hue is passed
through as the `--fdk-avatar-hue` custom property on the element.

## Overriding

`Includes/FrontdeskAvatar` is a template like any other; override it the same
way as `Includes/FrontdeskHeader` (see [navigation.md](navigation.md)).

## Without Gravatar

Gravatar is a request to an outside server. Apps that load nothing from
outside (GDPR, a strict Content-Security-Policy) switch it off and show the
uploaded image or the initials:

```yaml
Atwx\SilverstripeFrontdeskKit\View\MemberAvatarExtension:
  gravatar: false
```
