<?php

namespace Atwx\SilverstripeFrontdeskKit\Controller;

use Atwx\SilverstripeFrontdeskKit\Model\RecentView;
use SilverStripe\Core\Manifest\ModuleResourceLoader;
use Atwx\SilverstripeFrontdeskKit\Navigation\FrontdeskNavigation;
use SilverStripe\i18n\i18n;
use SilverStripe\Security\Security;
use SilverStripe\Model\List\ArrayList;
use SilverStripe\View\TemplateGlobalProvider;

class FrontdeskTemplateProvider implements TemplateGlobalProvider
{
    /**
     * @return array<int, string>
     */
    public static function get_template_global_variables(): array
    {
        return [
            'FrontdeskLogo',
            'FrontdeskRecentViews',
            'FrontdeskLang',
            'FrontdeskMainNavigation',
            'FrontdeskMainNavigationStart',
            'FrontdeskMainNavigationEnd',
            'FrontdeskSecondaryNavigation',
            'FrontdeskUserInitials',
            'FrontdeskUserName',
            'FrontdeskSearchOverlay',
            'FrontdeskUserMenuAdminLinks',
            'FrontdeskPreferencesLink',
            'FrontdeskLogoTitle',
        ];
    }

    /**
     * Whether the header renders the overlay of the global search (config
     * FrontdeskController.search_overlay, logged-in members only).
     */
    public static function FrontdeskSearchOverlay(): bool
    {
        return (bool) FrontdeskController::config()->get('search_overlay') && Security::getCurrentUser() !== null;
    }

    /**
     * Whether the user menu shows Users, Groups and Settings (config
     * FrontdeskController.user_menu_admin_links).
     */
    public static function FrontdeskUserMenuAdminLinks(): bool
    {
        return (bool) FrontdeskController::config()->get('user_menu_admin_links');
    }

    /**
     * The member's settings page in the user menu of the header (config
     * FrontdeskController.preferences_link, empty: no entry).
     */
    public static function FrontdeskPreferencesLink(): string
    {
        return (string) FrontdeskController::config()->get('preferences_link');
    }

    /**
     * Text next to the logo in the header, e.g. the app's name beside the
     * company logo (config FrontdeskController.logo_title, empty: none).
     */
    public static function FrontdeskLogoTitle(): string
    {
        return (string) FrontdeskController::config()->get('logo_title');
    }

    public static function FrontdeskLogo(): ?string
    {
        $logo = FrontdeskController::config()->get('logo');
        if ($logo) {
            return ModuleResourceLoader::resourceURL($logo);
        }
        return null;
    }

    /**
     * Header entries (FrontdeskController.main_navigation), see FrontdeskNavigation.
     *
     * @return ArrayList<\SilverStripe\Model\ArrayData>
     */
    public static function FrontdeskMainNavigation(): ArrayList
    {
        return FrontdeskNavigation::singleton()->main();
    }

    /**
     * Main navigation entries on the left (horizontal navigation from lg up).
     *
     * @return ArrayList<\SilverStripe\Model\ArrayData>
     */
    public static function FrontdeskMainNavigationStart(): ArrayList
    {
        return FrontdeskNavigation::singleton()->mainAligned(false);
    }

    /**
     * Main navigation entries with align: 'end', right before the user menu.
     *
     * @return ArrayList<\SilverStripe\Model\ArrayData>
     */
    public static function FrontdeskMainNavigationEnd(): ArrayList
    {
        return FrontdeskNavigation::singleton()->mainAligned(true);
    }

    /**
     * @return ArrayList<\SilverStripe\Model\ArrayData>
     */
    public static function FrontdeskSecondaryNavigation(): ArrayList
    {
        return FrontdeskNavigation::singleton()->secondary();
    }

    /**
     * Initials of the current member for the avatar in the header.
     */
    public static function FrontdeskUserInitials(): string
    {
        $member = Security::getCurrentUser();
        if (!$member) {
            return '';
        }
        $initials = mb_strtoupper(mb_substr((string) $member->FirstName, 0, 1) . mb_substr((string) $member->Surname, 0, 1));
        return $initials ?: mb_strtoupper(mb_substr((string) $member->Email, 0, 1));
    }

    public static function FrontdeskUserName(): string
    {
        $member = Security::getCurrentUser();
        if (!$member) {
            return '';
        }
        $name = trim($member->FirstName . ' ' . $member->Surname);
        return $name !== '' ? $name : (string) $member->Email;
    }

    /**
     * The lang attribute of a page, e.g. "de-DE".
     */
    public static function FrontdeskLang(): string
    {
        return i18n::convert_rfc1766(i18n::get_locale());
    }

    /**
     * The current member's recently viewed records across all types (see
     * RecentView::recent()), for a start page:
     * <% include Atwx\SilverstripeFrontdeskKit\Includes\RecentViews %>
     *
     * @return ArrayList<\SilverStripe\Model\ArrayData>
     */
    public static function FrontdeskRecentViews(int $limit = 0): ArrayList
    {
        return RecentView::recent($limit);
    }
}
