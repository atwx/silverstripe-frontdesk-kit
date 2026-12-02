<?php

namespace Atwx\SilverstripeFrontdeskKit\View;

use Atwx\SilverstripeFrontdeskKit\Controller\FrontdeskController;
use Atwx\SilverstripeFrontdeskKit\Navigation\FrontdeskSidebarEntries;
use Atwx\SilverstripeFrontdeskKit\Tenancy\TenantManageController;
use Atwx\SilverstripeFrontdeskKit\Tenancy\TenantSwitch;
use Atwx\Tenancy\Model\Tenant;
use SilverStripe\Control\Controller;
use SilverStripe\Core\Config\Configurable;
use SilverStripe\Core\Extensible;
use SilverStripe\Core\Injector\Injectable;
use SilverStripe\Core\Injector\Injector;
use SilverStripe\Model\ArrayData;
use SilverStripe\Model\List\ArrayList;
use SilverStripe\Security\Member;
use SilverStripe\Security\Security;
use SilverStripe\View\TemplateGlobalProvider;

/**
 * The app shell's data (docs/app-shell.md): what Includes/FrontdeskSidebar,
 * Includes/FrontdeskMobileBar and Includes/FrontdeskAppShell read, built from
 * config and FrontdeskController.main_navigation / secondary_navigation, so an
 * app gets the sidebar without PHP of its own.
 *
 *   Atwx\SilverstripeFrontdeskKit\View\FrontdeskShell:
 *     enabled: true
 *     app_name: 'friendlymaps'
 *     logo: '/favicon.svg'
 *     product_color: '#…'
 *     preferences_link: 'profile'
 *
 * main_navigation: the sections (see FrontdeskSidebarEntries::fromNavigation());
 * entries with `pinned: true` go into the bar at the bottom on phones (the
 * first ones when none is pinned), the others behind "More".
 * secondary_navigation: "Administration" in the member menu.
 *
 * Apps change or add to it with an extension's updateShell(ArrayData $shell),
 * e.g. a switcher in the head (Switcher, Icon) or a search field (Search).
 *
 * Available in templates as $FrontdeskShell: null when off or nobody is
 * logged in (log in and public pages render without the shell); with
 * `guests: true` also for visitors, then with "Log in" instead of the member menu.
 */
class FrontdeskShell implements TemplateGlobalProvider
{
    use Configurable;
    use Extensible;
    use Injectable;

    private static bool $enabled = false;

    private static string $app_name = '';

    /** URL of the app's mark (in the sidebar's head and the phone header). */
    private static string $logo = '';

    /** The app's colour (CSS colour), e.g. for its name above a head switcher. */
    private static string $product_color = '';

    /** The member's settings page in the member menu ('' for none). */
    private static string $preferences_link = '';

    /** "Profile" in the member menu: the kit's ProfileController, or an app's own account page. */
    private static string $profile_link = 'profile';

    /**
     * The tenant menu at the top left (TenantSwitch, docs/tenants.md): switch
     * between the member's tenants, "New tenant" and "Manage tenants" for
     * those who may; needs atwx/silverstripe-tenancy.
     */
    private static bool $tenant_switch = false;

    /**
     * The page for "New tenant" and "Manage tenants" in the tenant menu (its
     * Link() and Link('add')); shown to who may view it. Default: the kit's
     * Tenancy\TenantManageController (mandanten), e.g. an app's own platform page.
     */
    private static string $tenant_manage_controller = '';

    /**
     * The shell also for visitors who are not logged in (e.g. readers of a
     * shared page): the same sidebar, filtered by the entries' controller and
     * permission, with "Log in" in place of the member menu.
     */
    private static bool $guests = false;

    /**
     * Only the page scrolls, not the window: sidebar, top bar, phone header and
     * bar stay where they are, and a scroll bar on long pages does not move the
     * top bar (docs/app-shell.md).
     */
    private static bool $scroll_main = false;

    /** Entries in the bar at the bottom when none is pinned. */
    private static int $mobile_entries = 3;

    /** @var ?\WeakMap<object, ?ArrayData> built per request */
    private static ?\WeakMap $built = null;

    public static function get_template_global_variables(): array
    {
        return ['FrontdeskShell' => 'current'];
    }

    public static function current(): ?ArrayData
    {
        if (!static::config()->get('enabled')) {
            return null;
        }
        $member = Security::getCurrentUser();
        if (!$member && !static::config()->get('guests')) {
            return null;
        }
        $request = Controller::curr()?->getRequest();
        if (!$request) {
            return static::singleton()->build($member);
        }
        self::$built ??= new \WeakMap();
        if (!self::$built->offsetExists($request)) {
            self::$built[$request] = static::singleton()->build($member);
        }
        return self::$built[$request];
    }

    /**
     * With tenant_switch: the app's mark, next to it the product's name above
     * the current tenant with a menu to switch, from two tenants on, and
     * always for those who may create tenants (before the first one with
     * "No tenant yet").
     */
    protected function addTenantSwitch(ArrayData $shell, Member $member): void
    {
        if (!static::config()->get('tenant_switch') || !class_exists(Tenant::class)) {
            return;
        }
        $tenants = TenantSwitch::singleton()->forMember($member);
        $class = (string) static::config()->get('tenant_manage_controller') ?: TenantManageController::class;
        $manage = class_exists($class) ? Injector::inst()->get($class) : null;
        $canManage = $manage instanceof Controller && $manage->canView($member);
        // From two tenants on; with the right to create tenants always, even before the first.
        if (count($tenants) < 2 && !$canManage) {
            return;
        }
        $color = (string) static::config()->get('product_color');
        $switcher = FrontdeskSidebarSwitcher::create()
            ->withProduct((string) static::config()->get('app_name'), $color !== '' ? $color : null);
        foreach ($tenants as $tenant) {
            $switcher->option($tenant['Title'], $tenant['Link'], $tenant['Current']);
        }
        if ($canManage) {
            $link = trim((string) $manage->Link(), '/');
            $switcher->withAddLink($link . '/add', _t(self::class . '.NEW_TENANT', 'New tenant'));
            $switcher->withManageLink($link, _t(self::class . '.MANAGE_TENANTS', 'Manage tenants'));
        }
        if (!$tenants) {
            $switcher->option(_t(self::class . '.NO_TENANT', 'No tenant yet'), '', true);
        }
        $shell->setField('Switcher', $switcher);
        $shell->setField('HeaderTitle', $switcher->ActiveTitle());
    }

    public function build(?Member $member): ?ArrayData
    {
        $config = static::config();
        $sections = FrontdeskSidebarEntries::fromNavigation(
            (array) FrontdeskController::config()->get('main_navigation')
        );
        $sections->first()?->setField('Key', $sections->first()->Key ?: 'main');
        $tools = FrontdeskSidebarEntries::navigationItems(
            (array) FrontdeskController::config()->get('secondary_navigation')
        );

        // Phones: pinned entries (else the first ones) in the bar, the rest behind "More".
        $all = [];
        foreach ($sections as $section) {
            foreach ($section->Items as $item) {
                $all[] = $item;
            }
        }
        $pinned = array_values(array_filter($all, fn ($item) => (bool) $item->Pinned));
        $leading = $pinned ?: array_slice($all, 0, max(0, (int) $config->get('mobile_entries')));
        $more = array_values(array_filter($all, fn ($item) => !in_array($item, $leading, true)));

        $name = (string) $config->get('app_name');
        $logo = (string) $config->get('logo');
        $mark = $logo !== '' ? '<img src="' . htmlspecialchars($logo, ENT_QUOTES) . '" alt="">' : '';
        $shell = ArrayData::create([
            'AppName' => $name,
            'Logo' => $logo,
            'ProductColor' => (string) $config->get('product_color'),
            'ScrollMain' => (bool) $config->get('scroll_main'),
            'Icon' => $mark,
            'Brand' => '<a href="/" class="flex-1 min-w-0 flex items-center gap-2 font-semibold text-lg">'
                . $mark . '<span class="truncate">' . htmlspecialchars($name, ENT_QUOTES) . '</span></a>',
            'Switcher' => null,
            'HeaderTitle' => null,
            'Search' => null,
            'Sections' => $sections,
            'Tools' => $tools,
            'ToolsOpen' => (bool) $tools->find('Active', true),
            'CurrentMember' => $member,
            'MemberName' => $member ? ($member->getName() ?: (string) $member->Email) : '',
            'LoginLink' => $member ? '' : $this->loginLink(),
            'PreferencesLink' => (string) $config->get('preferences_link'),
            'ProfileLink' => (string) $config->get('profile_link'),
            // ArrayData{Link, Count, Active}: the bell next to the search field and in the phone header.
            'Notifications' => null,
            'FooterExtra' => '',
            'Leading' => ArrayList::create($leading),
            'More' => ArrayList::create($more),
            'MoreActive' => (bool) array_filter($more, fn ($item) => (bool) $item->Active),
            'CenterAction' => null,
            'Trailing' => ArrayList::create(),
        ]);
        if ($member) {
            $this->addTenantSwitch($shell, $member);
        }
        $this->extend('updateShell', $shell);
        return $shell;
    }

    /**
     * Log in, back to the page shown (visitors only, see $guests).
     */
    protected function loginLink(): string
    {
        $url = (string) Controller::curr()?->getRequest()?->getURL(true);
        return Security::login_url() . '?BackURL=' . rawurlencode('/' . ltrim($url, '/'));
    }
}
