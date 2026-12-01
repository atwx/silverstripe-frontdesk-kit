<?php

namespace Atwx\SilverstripeFrontdeskKit\View;

use SilverStripe\Core\Config\Configurable;

/**
 * For apps with a Content-Security-Policy without 'unsafe-inline'
 * (docs/csp.md): the hashes of the kit's inline scripts, to add to script-src.
 *
 *   Atwx\SilverstripeFrontdeskKit\View\FrontdeskCsp:
 *     theme_legacy_keys: ['fb-theme']   # the LegacyKey the app passes to FrontdeskThemeScript
 *
 *   $policy[] = "script-src 'self' " . implode(' ', FrontdeskCsp::scriptHashes());
 */
class FrontdeskCsp
{
    use Configurable;

    /**
     * The LegacyKey values the app passes to Includes/FrontdeskThemeScript
     * ('' or none: without one).
     *
     * @var list<string>
     */
    private static array $theme_legacy_keys = [];

    /**
     * @return list<string> CSP sources ('sha256-…') of the kit's inline scripts
     */
    public static function scriptHashes(): array
    {
        $keys = (array) static::config()->get('theme_legacy_keys') ?: [''];
        return array_values(array_unique(array_map(
            static fn ($key): string => FrontdeskThemeScript::hash((string) $key),
            $keys
        )));
    }
}
