<?php

namespace Atwx\SilverstripeFrontdeskKit\Navigation;

use SilverStripe\Control\Controller;
use SilverStripe\Security\Permission;

/**
 * Shared helpers of the kit's navigation builders (FrontdeskNavigation's
 * horizontal navigation, FrontdeskSidebarEntries' sidebar entries): whether an
 * entry is allowed for the current member (controller canView()/permission),
 * whether a link is the active one for the current URL, and resolving a badge
 * callable to a displayable value.
 */
class NavigationEntries
{
    public const ICON_COLORS = [
        'primary', 'secondary', 'accent', 'neutral', 'error', 'warning', 'success', 'info',
    ];

    public const DEFAULT_ICON_COLOR = 'base-content/60';

    /**
     * A DaisyUI color token for an entry's own icon (see FrontdeskSidebarEntries,
     * FrontdeskSidebarSwitcher), falling back to muted for an unset/unknown one.
     */
    public static function iconColor(?string $color): string
    {
        return $color !== null && in_array($color, self::ICON_COLORS, true) ? $color : self::DEFAULT_ICON_COLOR;
    }

    /**
     * Whether $url is on $link: the same page, or below it
     * ("followups" matches "followups/view/3"). Empty $link never matches.
     */
    public static function isActive(string $url, string $link): bool
    {
        return $link !== '' && ($url === $link || str_starts_with($url, $link . '/'));
    }

    /**
     * Whether an entry is shown to the current member: its controller's
     * canView() (if any) and its permission code(s) (any of them, if any).
     *
     * @param array<string, mixed> $entry
     */
    public static function allowed(array $entry): bool
    {
        $class = $entry['controller'] ?? null;
        if ($class) {
            if (!is_string($class) || !class_exists($class) || !singleton($class)->canView()) {
                return false;
            }
        }
        $codes = $entry['permission'] ?? null;
        if ($codes) {
            return Permission::check(array_values((array) $codes), 'any');
        }
        return true;
    }

    /**
     * Resolves a badge callable ("Class::method", [Class, method] or a
     * closure) to a displayable string: '' for null, 0, '0' and false.
     */
    public static function badge(mixed $callable): string
    {
        if (is_string($callable) && str_contains($callable, '::')) {
            $callable = explode('::', $callable, 2);
        }
        if (!is_callable($callable)) {
            return '';
        }
        $value = $callable();
        return $value === null || $value === 0 || $value === '0' || $value === false ? '' : (string) $value;
    }

    /**
     * The current request's URL, trimmed of leading/trailing slashes, for the
     * active-matching of a navigation built without an explicit $url.
     */
    public static function currentURL(): string
    {
        $request = Controller::curr()?->getRequest();
        return $request ? trim((string) $request->getURL(), '/') : '';
    }
}
