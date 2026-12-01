<?php

namespace Atwx\SilverstripeFrontdeskKit\Tenancy;

use Atwx\Tenancy\Model\Tenant;
use Atwx\Tenancy\Resolver\SessionStrategy;
use Atwx\Tenancy\TenantScope;
use SilverStripe\Control\Controller;
use SilverStripe\Control\HTTPRequest;
use SilverStripe\Control\HTTPResponse;
use SilverStripe\Security\Security;

/**
 * mandant/<ID>: works in this tenant from now on (for the session), then the
 * start page, as the page before belongs to the other tenant. Like a link to a
 * tenant's domain it needs no security token (which would not hold on another
 * host anyway): only who may access the tenant gets there.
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
