<?php

namespace Atwx\SilverstripeFrontdeskKit\Tenancy;

use Atwx\Tenancy\Model\Tenant;
use Atwx\Tenancy\Resolver\SessionStrategy;
use Atwx\Tenancy\TenantScope;
use SilverStripe\Control\Controller;
use SilverStripe\Control\HTTPRequest;
use SilverStripe\Control\HTTPResponse;
use SilverStripe\Security\Security;
use SilverStripe\Security\SecurityToken;

/**
 * mandant/<ID>: works in this tenant from now on (for the session), then the
 * start page, as the page before belongs to the other tenant. Links of the
 * sidebar's tenant menu (TenantSwitch) carry the security token.
 */
class TenantSwitchController extends Controller
{
    private static array $url_handlers = [
        '$ID!' => 'index',
    ];

    private static array $allowed_actions = ['index'];

    public function index(HTTPRequest $request): HTTPResponse
    {
        $member = Security::getCurrentUser();
        if (!$member) {
            return Security::permissionFailure($this);
        }
        if (!SecurityToken::inst()->checkRequest($request)) {
            return $this->httpError(400);
        }
        // The other tenant and the membership in it lie outside the current tenant's scope.
        $tenant = TenantScope::withoutScope(function () use ($request, $member): ?Tenant {
            $tenant = Tenant::get()->byID((int) $request->param('ID'));
            return $tenant && $tenant->Active && $tenant->canAccess($member) ? $tenant : null;
        });
        if (!$tenant) {
            return $this->httpError(404);
        }
        SessionStrategy::remember($request, $tenant);
        return $this->redirect('/');
    }
}
