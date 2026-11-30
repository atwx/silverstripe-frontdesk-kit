<%-- A Member's avatar: uploaded image, else Gravatar, else initials on a
     hue-derived background. $Size: 'xs'/'sm'/'md'/'lg', default 'sm'. Scope
     to a Member (e.g. <% with $CurrentMember %>…<% end_with %>) — requires
     Atwx\SilverstripeFrontdeskKit\View\MemberAvatarExtension on Member (opt-in,
     see docs/avatar.md). --%>
<span class="fdk-avatar fdk-avatar-<% if $Size %>$Size<% else %>sm<% end_if %>" style="--fdk-avatar-hue: $AvatarHue"
      title="$AvatarName.ATT" role="img" aria-label="$AvatarName.ATT">$AvatarInitials<% if $AvatarImageURL %><img src="$AvatarImageURL.ATT" alt="" loading="lazy" referrerpolicy="no-referrer" onerror="this.remove()"><% end_if %></span>
