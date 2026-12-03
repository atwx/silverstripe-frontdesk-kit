<?php

namespace Atwx\SilverstripeFrontdeskKit\View;

use SilverStripe\Core\Config\Configurable;
use SilverStripe\Core\Injector\Injectable;
use SilverStripe\Core\Injector\Injector;
use SilverStripe\Core\Manifest\ModuleResourceLoader;
use SilverStripe\Model\ArrayData;
use SilverStripe\Model\List\ArrayList;
use SilverStripe\View\TemplateGlobalProvider;

/**
 * The apps of the suite, next to the member in the sidebar's foot
 * (Includes/FrontdeskAppSwitcher, docs/app-switcher.md): a button with the
 * suite's mark opens a list of the apps, each with its logo, name and a short
 * description; the current one is marked. Without single sign-on yet it only
 * points to the other apps.
 *
 * Off by default; an app switches it on and names itself:
 *
 *   Atwx\SilverstripeFrontdeskKit\View\FrontdeskAppSwitcher:
 *     enabled: true
 *     current: friendlyboard
 *
 * Available in templates as $FrontdeskAppSwitcher (null when off).
 */
class FrontdeskAppSwitcher implements TemplateGlobalProvider
{
    use Configurable;
    use Injectable;

    private static bool $enabled = false;

    /** Key in apps of the app this is. */
    private static string $current = '';

    private static string $title = 'friendlysuite';

    /** The suite's mark: a file of the kit (client/suite/) or a URL. */
    private static string $logo = 'friendlysuite.svg';

    /**
     * Class (implementing AppSwitcherFilter) that decides which of the apps the person sees, e.g. only
     * those they may use. Without one every app is listed.
     */
    private static string $filter = '';

    /**
     * Whether the log in page shows the logos of all apps of the suite above the form, to say that this
     * signs in to the whole suite (the app that is the sign-in switches it on).
     */
    private static bool $show_on_login = false;

    /**
     * key => [title, description, logo (file in client/suite/ or URL), url (optional)].
     *
     * @var array<string, array<string, string>>
     */
    private static array $apps = [
        'friendlyteam' => [
            'title' => 'friendlyteam',
            'description' => 'Anmeldung und Zugriff für die friendly-Apps',
            'logo' => 'friendlyteam.svg',
            'url' => 'https://friendlyteam.atw.cx',
        ],
        'friendlyboard' => [
            'title' => 'friendlyboard',
            'description' => 'Projekte, Aufgaben und Wochenplanung im Team',
            'logo' => 'friendlyboard.svg',
            'url' => 'https://friendlyboard.eu',
        ],
        'friendlyplay' => [
            'title' => 'friendlyplay',
            'description' => 'Bestenlisten, Signale und Achievements für Spiele',
            'logo' => 'friendlyplay.svg',
            'url' => 'https://friendlyplay.eu',
        ],
        'friendlybase' => [
            'title' => 'friendlybase',
            'description' => 'Dokumentation und Konzepte in gemeinsamen Räumen',
            'logo' => 'friendlybase.svg',
            'url' => 'https://friendlybase.eu',
        ],
        'friendlymaps' => [
            'title' => 'friendlymaps',
            'description' => 'Eigene Vektorkarten für Websites und Apps',
            'logo' => 'friendlymaps.svg',
            'url' => 'https://friendlymaps.eu',
        ],
        'friendlydesk' => [
            'title' => 'friendlydesk',
            'description' => 'Formulare, Kampagnen und Vorlagen',
            'logo' => 'friendlydesk.svg',
            'url' => 'https://friendlydesk.eu',
        ],
    ];

    public static function get_template_global_variables(): array
    {
        return [
            'FrontdeskAppSwitcher' => 'forTemplate',
            'FrontdeskSuiteLogos' => 'suiteLogos',
        ];
    }

    public static function forTemplate(): ?ArrayData
    {
        $config = static::config();
        if (!$config->get('enabled')) {
            return null;
        }
        $current = (string) $config->get('current');
        $list = (array) $config->get('apps');
        $filter = (string) $config->get('filter');
        if ($filter !== '' && class_exists($filter)) {
            $filterer = Injector::inst()->get($filter);
            if ($filterer instanceof AppSwitcherFilter) {
                $list = $filterer->filter($list, $current);
            }
        }
        $apps = ArrayList::create();
        foreach ($list as $key => $app) {
            if (!is_array($app) || empty($app['title'])) {
                continue;
            }
            $apps->push(ArrayData::create([
                'Key' => (string) $key,
                'Title' => (string) $app['title'],
                'Description' => (string) ($app['description'] ?? ''),
                'Logo' => static::logoURL((string) ($app['logo'] ?? '')),
                // The other apps link to their site; this one does not.
                'Href' => (string) $key === $current ? '' : (string) ($app['url'] ?? ''),
                'IsCurrent' => (string) $key === $current,
            ]));
        }
        if (!$apps->count()) {
            return null;
        }
        return ArrayData::create([
            'Title' => (string) $config->get('title'),
            'Logo' => static::logoURL((string) $config->get('logo')),
            'Apps' => $apps,
        ]);
    }

    /**
     * The logos of every app of the suite (not narrowed by the filter: nobody is signed in on the log in
     * page), for above the log in form; null unless show_on_login is on.
     */
    public static function suiteLogos(): ?ArrayList
    {
        $config = static::config();
        if (!$config->get('enabled') || !$config->get('show_on_login')) {
            return null;
        }
        $logos = ArrayList::create();
        foreach ((array) $config->get('apps') as $key => $app) {
            if (is_array($app) && !empty($app['title'])) {
                $logos->push(ArrayData::create([
                    'Key' => (string) $key,
                    'Title' => (string) $app['title'],
                    'Logo' => static::logoURL((string) ($app['logo'] ?? '')),
                ]));
            }
        }
        return $logos->count() ? $logos : null;
    }

    /**
     * A file name means one of the kit's logos (client/suite/), anything with a
     * slash a URL of its own.
     */
    private static function logoURL(string $logo): string
    {
        if ($logo === '' || str_contains($logo, '/')) {
            return $logo;
        }
        return (string) ModuleResourceLoader::resourceURL('atwx/silverstripe-frontdesk-kit:client/suite/' . $logo);
    }
}
