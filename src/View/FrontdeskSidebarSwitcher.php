<?php

namespace Atwx\SilverstripeFrontdeskKit\View;

use Atwx\SilverstripeFrontdeskKit\Navigation\NavigationEntries;
use SilverStripe\Model\ArrayData;
use SilverStripe\Model\List\ArrayList;

/**
 * The standard "current area, switchable" component of Includes/FrontdeskSidebar:
 * a big-button dropdown showing the current area (tenant, space, playspace,
 * game, …) with an optional icon, its options (searchable from RecordSwitcher's
 * searchable_from on), and a footer with an "add" link (withAddLink(), e.g.
 * "New playspace") and/or a "manage" link (withManageLink(), e.g. "Manage
 * playspaces"). Used both as the sidebar's header (replacing $Brand) and as a
 * section's own switcher.
 */
class FrontdeskSidebarSwitcher extends RecordSwitcher
{
    private ?string $icon = null;

    private ?string $iconColor = null;
    private ?string $productName = null;

    private ?string $productColor = null;


    private ?string $manageLink = null;

    private string $manageTitle = '';

    /**
     * @var list<array{link: string, title: string, icon: ?string}>
     */
    private array $menuLinks = [];

    private ?string $menuTitle = null;

    /**
     * Lucide icon shown next to the current title in the trigger button.
     *
     * Named withIcon() (not icon(), which the spec's naming scheme would
     * suggest) because PHP method names are case-insensitive: icon() and the
     * getter Icon() cannot both be declared. withIcon() also matches the
     * withAddLink()/withManageLink() naming of the other optional slots.
     */
    public function withIcon(string $icon): static
    {
        $this->icon = $icon;
        return $this;
    }

    public function Icon(): ?string
    {
        return $this->icon;
    }

    /**
     * DaisyUI color token for the trigger button's icon (see
     * FrontdeskSidebarEntries' icon_color); unset/unknown falls back to muted.
     */
    public function withIconColor(string $color): static
    {
        $this->iconColor = $color;
        return $this;
    }

    public function IconColor(): string
    {
        return NavigationEntries::iconColor($this->iconColor);
    }

    /**
     * The product's name, small and in its colour (any CSS colour, default the
     * theme's primary), above the current title inside the trigger button: the
     * whole area next to the app's mark switches, as high as the mark.
     */
    public function withProduct(string $name, ?string $color = null): static
    {
        $this->productName = $name;
        $this->productColor = $color;
        return $this;
    }

    public function ProductName(): ?string
    {
        return $this->productName;
    }

    public function ProductColor(): ?string
    {
        return $this->productColor;
    }

    /**
     * A second footer link, distinct from the inherited AddLink (e.g. "New
     * playspace" via withAddLink() and "Manage playspaces" via this).
     */
    public function withManageLink(string $link, string $title): static
    {
        $this->manageLink = $link;
        $this->manageTitle = $title;
        return $this;
    }

    public function ManageLink(): ?string
    {
        return $this->manageLink;
    }

    public function ManageTitle(): string
    {
        return $this->manageTitle;
    }

    /**
     * Links about the current area at the top of the menu, above the options
     * (e.g. a space's "Settings" and "Team"); with withMenuTitle() under a
     * small heading.
     */
    public function withMenuLink(string $link, string $title, ?string $icon = null): static
    {
        $this->menuLinks[] = ['link' => $link, 'title' => $title, 'icon' => $icon];
        return $this;
    }

    public function withMenuTitle(string $title): static
    {
        $this->menuTitle = $title;
        return $this;
    }

    public function MenuTitle(): ?string
    {
        return $this->menuTitle;
    }

    public function MenuLinks(): ArrayList
    {
        return ArrayList::create(array_map(
            static fn (array $row): ArrayData => ArrayData::create([
                'Link' => $row['link'],
                'Title' => $row['title'],
                'Icon' => $row['icon'],
            ]),
            $this->menuLinks
        ));
    }
}
