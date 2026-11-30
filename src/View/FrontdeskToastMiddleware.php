<?php

namespace Atwx\SilverstripeFrontdeskKit\View;

use SilverStripe\Control\HTTPRequest;
use SilverStripe\Control\HTTPResponse;
use SilverStripe\Control\Middleware\HTTPMiddleware;

/**
 * Hands the toasts collected during an HTMX request to its answer (see
 * FrontdeskToast::deliver()), so apps need no handleRequest() override of
 * their own. Registered after SessionMiddleware (_config/toasts.yml), so the
 * session is still open when the toasts are taken out of it.
 */
class FrontdeskToastMiddleware implements HTTPMiddleware
{
    public function process(HTTPRequest $request, callable $delegate): HTTPResponse
    {
        $response = $delegate($request);
        if (!$response instanceof HTTPResponse) {
            return $response;
        }
        return FrontdeskToast::deliver($request, $response);
    }
}
