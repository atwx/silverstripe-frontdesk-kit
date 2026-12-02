<?php

namespace Atwx\SilverstripeFrontdeskKit\View;

use SilverStripe\Control\Controller;
use SilverStripe\Control\HTTPRequest;
use SilverStripe\Control\HTTPResponse;
use SilverStripe\View\TemplateGlobalProvider;

/**
 * Short messages at the bottom right of the screen ("Saved.", "Discarded –
 * Undo", "Added – View task"), rendered by Includes/FrontdeskToasts and
 * client/src/js/toasts.js. See docs/toasts.md.
 *
 * Collected in the session. An HTMX answer carries them as HX-Trigger
 * "fdk-toast" (deliver(), called for every request by
 * FrontdeskToastMiddleware); a full page as data-toasts on #fdk-toasts
 * ($FrontdeskToasts in the include). A redirect or reload leaves them for the
 * page that follows.
 */
class FrontdeskToast implements TemplateGlobalProvider
{
    public const EVENT = 'fdk-toast';

    private const SESSION_KEY = 'FDK.Toasts';

    /** Waiting messages kept at most (pages without the include never take them). */
    private const KEEP = 10;

    private const TYPES = ['success', 'error', 'info'];

    public static function get_template_global_variables(): array
    {
        return [
            'FrontdeskToasts' => 'pending',
        ];
    }

    /**
     * A message, optionally with a button (see undo() and open()); $type
     * 'error' or 'info' marks it (colour), 'success' is the plain default.
     *
     * @param ?array<string, mixed> $action
     */
    public static function add(string $text, ?array $action = null, string $type = 'success'): void
    {
        $request = self::request();
        if (!$request?->hasSession()) {
            return;
        }
        $toast = ['text' => $text];
        if ($action !== null) {
            $toast['action'] = $action;
        }
        if ($type !== 'success' && in_array($type, self::TYPES, true)) {
            $toast['type'] = $type;
        }
        $toasts = array_slice([...self::stored($request), $toast], -self::KEEP);
        $request->getSession()->set(self::SESSION_KEY, $toasts);
    }

    /**
     * Button "Undo": a POST to $url with $values; the message stays longer.
     *
     * @param array<string, scalar|null> $values
     * @return array<string, mixed>
     */
    public static function undo(string $url, array $values = []): array
    {
        return ['label' => _t(self::class . '.UNDO', 'Undo'), 'post' => $url, 'values' => $values];
    }

    /**
     * Button that opens $url; or, where the page has an element matching
     * $target (default: data-panel-target on #fdk-toasts), loads $panel into
     * it instead (a detail drawer, say).
     *
     * @return array<string, mixed>
     */
    public static function open(string $label, string $url, ?string $panel = null, ?string $target = null): array
    {
        return array_filter(
            ['label' => $label, 'url' => $url, 'panel' => $panel, 'target' => $target],
            fn ($value) => $value !== null
        );
    }

    /**
     * The waiting messages as JSON for the page, taken out of the session.
     */
    public static function pending(): string
    {
        return (string) json_encode(self::take(self::request()));
    }

    /**
     * Puts the waiting messages into an HTMX answer that is shown in place.
     * Answers that lead elsewhere (redirect, HX-Refresh/-Redirect/-Location)
     * leave them for the next page.
     */
    public static function deliver(HTTPRequest $request, HTTPResponse $response): HTTPResponse
    {
        if (!$request->getHeader('HX-Request') || !$request->hasSession() || $response->isRedirect()
            || $response->getHeader('HX-Refresh') || $response->getHeader('HX-Redirect')
            || $response->getHeader('HX-Location')
        ) {
            return $response;
        }
        $toasts = self::take($request);
        if (!$toasts) {
            return $response;
        }
        // HX-Trigger is a list of event names or a JSON object.
        $existing = trim((string) $response->getHeader('HX-Trigger'));
        $events = str_starts_with($existing, '{')
            ? (array) json_decode($existing, true)
            : array_fill_keys(array_filter(array_map('trim', explode(',', $existing))), '');
        $events[self::EVENT] = ['toasts' => $toasts];
        // Escaped unicode keeps the header ASCII.
        return $response->addHeader('HX-Trigger', (string) json_encode($events));
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function take(?HTTPRequest $request): array
    {
        $toasts = self::stored($request);
        if ($toasts) {
            $request?->getSession()->clear(self::SESSION_KEY);
        }
        return $toasts;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function stored(?HTTPRequest $request): array
    {
        return $request && $request->hasSession() ? (array) $request->getSession()->get(self::SESSION_KEY) : [];
    }

    private static function request(): ?HTTPRequest
    {
        return Controller::curr()?->getRequest();
    }
}
