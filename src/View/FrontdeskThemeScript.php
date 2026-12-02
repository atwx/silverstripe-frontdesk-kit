<?php

namespace Atwx\SilverstripeFrontdeskKit\View;

use SilverStripe\View\TemplateGlobalProvider;

/**
 * The code of Includes/FrontdeskThemeScript (light or dark before the first
 * paint, docs/theme.md) and its hash for a Content-Security-Policy without
 * 'unsafe-inline' (FrontdeskCsp::scriptHashes()).
 */
class FrontdeskThemeScript implements TemplateGlobalProvider
{
    public static function get_template_global_variables(): array
    {
        return ['FrontdeskThemeScriptCode' => 'code'];
    }

    /**
     * The script's code: the choice (system, light, dark) kept under "fdk-theme";
     * $legacyKey: an app's former key, taken over once.
     */
    public static function code(?string $legacyKey = null): string
    {
        // A storage key: letters, digits and - _ . : only, so it is safe in a JS string.
        $key = preg_replace('/[^A-Za-z0-9_.:-]/', '', (string) $legacyKey);
        $legacy = $key !== '' ? "'" . $key . "'" : null;
        $read = $legacy !== null
            ? "c=localStorage.getItem('fdk-theme')||localStorage.getItem($legacy)||'system';"
                . "if(localStorage.getItem($legacy)!==null){localStorage.setItem('fdk-theme',c);localStorage.removeItem($legacy);}"
            : "c=localStorage.getItem('fdk-theme')||'system';";
        return "(function(){var c='system';try{" . $read . "}catch(e){}"
            . "var d=c==='dark'||(c==='system'&&window.matchMedia('(prefers-color-scheme: dark)').matches);"
            . "document.documentElement.setAttribute('data-theme',d?'dark':'light');})();";
    }

    /** CSP source for the script with this legacy key, e.g. 'sha256-…'. */
    public static function hash(?string $legacyKey = null): string
    {
        return "'sha256-" . base64_encode(hash('sha256', static::code($legacyKey), true)) . "'";
    }
}
