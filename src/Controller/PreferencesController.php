<?php

namespace Atwx\SilverstripeFrontdeskKit\Controller;

use SilverStripe\Control\Controller;
use SilverStripe\Control\HTTPRequest;
use SilverStripe\Security\Security;
use SilverStripe\View\SSViewer;

/**
 * preferences: the member's own settings (docs/app-shell.md), for apps without
 * a page of their own (FrontdeskShell preferences_link: 'preferences'). The
 * appearance (light, dark, like the system) comes with the kit; an app adds
 * its sections by overriding Includes/FrontdeskPreferencesExtra.
 */
class PreferencesController extends Controller
{
    private static $url_segment = 'preferences';

    private static $allowed_actions = ['index'];

    public function index(HTTPRequest $request)
    {
        if (!Security::getCurrentUser()) {
            return Security::permissionFailure($this);
        }
        return [];
    }

    public function Title(): string
    {
        return _t(self::class . '.TITLE', 'My settings');
    }

    public function Link($action = null): string
    {
        return Controller::join_links('/', static::config()->get('url_segment'), $action);
    }

    public function getViewer($action): SSViewer
    {
        return SSViewer::create([static::class, 'Page']);
    }
}
