<?php

namespace Atwx\SilverstripeFrontdeskKit\Navigation;

use SilverStripe\Model\ArrayData;
use SilverStripe\Model\List\ArrayList;

/**
 * Entries of Includes/FrontdeskSidebar (and FrontdeskMobileBar, which shares
 * the same entry shape). Unlike FrontdeskNavigation's horizontal navigation,
 * there is no config convention here: a consuming app builds the rows array
 * itself (from its own controllers/areas) and passes it to entries().
 *
 * Each row is an array with keys:
 *   - icon: Lucide icon name (kebab case)
 *   - title: label
 *   - link: URL, the active match
 *   - controller: optional; the entry is shown only if its canView() allows it
 *   - permission: optional permission code (or a list, any of them)
 *   - indicators: optional, the full form: [['value' => '3', 'variant' => 'error'], ...]
 *     'variant' is a DaisyUI color token ('primary', 'secondary', 'accent',
 *     'neutral', 'error', 'warning', 'success', 'info') or 'plain' (muted
 *     text instead of a pill)
 *   - count: optional shorthand for one 'plain' indicator
 *   - alert: optional shorthand for one 'error' indicator
 *     (count/alert/indicators can be combined; all become one Indicators list)
 *   - icon_color: optional, a DaisyUI color token ('primary', 'secondary',
 *     'accent', 'neutral', 'error', 'warning', 'success', 'info') for the
 *     entry's own icon (e.g. a recognisable colour per area, like
 *     friendlyboard's sidebar); defaults to muted ('base-content/60') like an
 *     unset one always rendered before
 *   - marker: optional ['icon' => lucide name, 'title' => meaning], a quiet
 *     icon after the title (e.g. a project that is waiting)
 *   - external: optional bool; opens in a new tab (target="_blank") and shows
 *     an external-link icon after the title, so it is clear before clicking
 *     that the entry leaves the app (e.g. a wiki hosted elsewhere)
 *   - hotkey: optional keyboard shortcut that opens the entry, e.g. 'g i'
 *     (data-fdk-hotkey, docs/hotkeys.md)
 */
class FrontdeskSidebarEntries
{
    /**
     * @param array<int, array<string, mixed>> $rows
     * @return ArrayList<ArrayData>
     */
    public static function entries(array $rows, ?string $url = null): ArrayList
    {
        $entries = ArrayList::create();
        $url ??= NavigationEntries::currentURL();
        foreach ($rows as $row) {
            if (!is_array($row) || !NavigationEntries::allowed($row)) {
                continue;
            }
            $link = (string) ($row['link'] ?? '');
            $entries->push(ArrayData::create([
                'Icon' => (string) ($row['icon'] ?? ''),
                'IconColor' => NavigationEntries::iconColor($row['icon_color'] ?? null),
                'Title' => (string) ($row['title'] ?? ''),
                'Link' => $link,
                'Active' => NavigationEntries::isActive($url, $link),
                'Indicators' => static::indicators($row),
                'External' => (bool) ($row['external'] ?? false),
                'Marker' => static::marker($row['marker'] ?? null),
                'Hotkey' => (string) ($row['hotkey'] ?? ''),
            ]));
        }
        return $entries;
    }

    /**
     * Sections of Includes/FrontdeskSidebar from navigation config in the shape
     * of FrontdeskController.main_navigation (segment/link, title, icon,
     * icon_color, controller, permission, badge, badge_secondary, children,
     * pinned, hotkey): consecutive entries form one section, an entry with children a
     * section of its own with the entry's title as heading. Badges become
     * indicators like in the horizontal navigation (badge primary,
     * badge_secondary neutral). Each entry keeps its config key (Key) and
     * Pinned.
     *
     * @param array<mixed> $config
     * @return ArrayList<ArrayData>
     */
    public static function fromNavigation(array $config, ?string $url = null): ArrayList
    {
        $url ??= NavigationEntries::currentURL();
        $sections = ArrayList::create();
        $plain = [];
        $flush = function () use (&$plain, $sections, $url): void {
            if ($plain) {
                $sections->push(ArrayData::create(['Items' => static::navigationItems($plain, $url)]));
                $plain = [];
            }
        };
        foreach ($config as $key => $entry) {
            if (!is_array($entry)) {
                continue;
            }
            if (isset($entry['children'])) {
                $flush();
                if (!NavigationEntries::allowed($entry)) {
                    continue;
                }
                $children = array_filter((array) $entry['children'], fn ($child) => is_array($child));
                $items = static::navigationItems($children, $url);
                if ($items->count()) {
                    $sections->push(ArrayData::create([
                        'Title' => (string) ($entry['title'] ?? ''),
                        'Key' => (string) $key,
                        'Items' => $items,
                    ]));
                }
                continue;
            }
            $plain[$key] = $entry;
        }
        $flush();
        return $sections;
    }

    /**
     * Sidebar entries of navigation config entries (see fromNavigation()).
     *
     * @param array<mixed> $config
     * @return ArrayList<ArrayData>
     */
    public static function navigationItems(array $config, ?string $url = null): ArrayList
    {
        $rows = [];
        $keys = [];
        foreach ($config as $key => $entry) {
            if (!is_array($entry) || isset($entry['children']) || !NavigationEntries::allowed($entry)) {
                continue;
            }
            $segment = trim((string) ($entry['segment'] ?? ''), '/');
            $link = (string) ($entry['link'] ?? $segment);
            $rows[] = [
                'icon' => (string) ($entry['icon'] ?? ''),
                'icon_color' => $entry['icon_color'] ?? null,
                'title' => (string) ($entry['title'] ?? $segment),
                'link' => $link,
                'external' => (bool) preg_match('#^[a-z][a-z0-9+.-]*://#i', $link),
                'hotkey' => $entry['hotkey'] ?? null,
                'indicators' => [
                    ['value' => NavigationEntries::badge($entry['badge'] ?? null), 'variant' => 'primary'],
                    ['value' => NavigationEntries::badge($entry['badge_secondary'] ?? null), 'variant' => 'neutral'],
                ],
            ];
            $keys[] = [(string) $key, !empty($entry['pinned']), !empty($entry['default'])];
        }
        $url ??= NavigationEntries::currentURL();
        $items = static::entries($rows, $url);
        foreach ($items as $i => $item) {
            [$key, $pinned, $default] = $keys[$i];
            $item->setField('Key', $key);
            $item->setField('Pinned', $pinned);
            // The start page belongs to the default entry.
            if ($default && $url === '') {
                $item->setField('Active', true);
            }
        }
        return $items;
    }

    /**
     * @param mixed $marker ['icon' => …, 'title' => …]
     */
    private static function marker(mixed $marker): ?ArrayData
    {
        if (!is_array($marker) || empty($marker['icon'])) {
            return null;
        }
        return ArrayData::create(['Icon' => (string) $marker['icon'], 'Title' => (string) ($marker['title'] ?? '')]);
    }

    /**
     * Normalises 'indicators' (full form), 'count' and 'alert' (shorthands)
     * into one Indicators list; a row may use any combination of them.
     *
     * @param array<string, mixed> $row
     * @return ArrayList<ArrayData>
     */
    private static function indicators(array $row): ArrayList
    {
        $indicators = ArrayList::create();
        foreach ((array) ($row['indicators'] ?? []) as $indicator) {
            if (!is_array($indicator) || !isset($indicator['value']) || $indicator['value'] === '') {
                continue;
            }
            $indicators->push(ArrayData::create([
                'Value' => (string) $indicator['value'],
                'Variant' => (string) ($indicator['variant'] ?? 'plain'),
            ]));
        }
        // Like the nav's badges, a falsy count (0, '0', null, '') shows nothing.
        if (!empty($row['count'])) {
            $indicators->push(ArrayData::create(['Value' => (string) $row['count'], 'Variant' => 'plain']));
        }
        if (!empty($row['alert'])) {
            $indicators->push(ArrayData::create(['Value' => (string) $row['alert'], 'Variant' => 'error']));
        }
        return $indicators;
    }
}
