<?php

namespace Atwx\SilverstripeFrontdeskKit\Tenancy;

use Atwx\Tenancy\Model\Tenant;
use Atwx\Tenancy\Model\TenantDomain;
use Atwx\Tenancy\Model\TenantMembership;
use Atwx\Tenancy\TenantResolver;
use Atwx\Tenancy\TenantScope;
use SilverStripe\Control\Controller;
use SilverStripe\Control\Director;
use SilverStripe\Core\Injector\Injectable;
use SilverStripe\Security\Member;
use SilverStripe\Security\Permission;
use SilverStripe\Security\Security;
use SilverStripe\Security\SecurityToken;

/**
 * The tenants a person can switch between at the top left of the sidebar
 * (FrontdeskShell tenant_switch, docs/tenants.md): active tenants with a
 * membership, all active tenants for platform staff. Needs
 * atwx/silverstripe-tenancy.
 *
 * A tenant with its own domain is opened there (the host decides the tenant,
 * HostStrategy). One without is chosen for the session
 * (TenantSwitchController at mandant/<ID>, SessionStrategy); that works on
 * hosts that are no tenant's domain, where the session is asked.
 */
class TenantSwitch
{
    use Injectable;

    /**
     * Whether the member may create tenants (and manage their own): platform
     * staff, and owners of a tenant.
     */
    public static function canCreate(?Member $member = null): bool
    {
        $member ??= Security::getCurrentUser();
        if (!$member) {
            return false;
        }
        if (Tenant::isPlatformStaff($member)) {
            return true;
        }
        return (bool) TenantScope::withoutScope(fn () => TenantMembership::get()
            ->filter(['MemberID' => (int) $member->ID, 'Role' => 'owner'])
            ->exists());
    }

    /**
     * @return list<array{ID: int, Title: string, Link: string, Current: bool}>
     */
    public function forMember(?Member $member): array
    {
        if ($member === null || !$member->ID) {
            return [];
        }
        $staff = Permission::checkMember($member, [Tenant::PERMISSION_ALL, 'ADMIN']);
        $currentID = TenantResolver::singleton()->currentID();
        $host = TenantDomain::normalise(Controller::curr()?->getRequest()?->getHost());
        $token = SecurityToken::inst()->getValue();
        return TenantScope::withoutScope(function () use ($member, $staff, $currentID, $host, $token): array {
            $tenants = Tenant::get()->filter('Active', true)->sort('Title');
            if (!$staff) {
                $tenants = $tenants->filter('Memberships.MemberID', (int) $member->ID);
            }
            $list = [];
            foreach ($tenants as $tenant) {
                $domain = TenantDomain::normalise($tenant->PrimaryDomain());
                $list[] = [
                    'ID' => (int) $tenant->ID,
                    'Title' => (string) $tenant->Title,
                    'Link' => $domain !== '' && $domain !== $host
                        ? Director::protocol() . $domain . '/'
                        : 'mandant/' . $tenant->ID . ($token ? '?SecurityID=' . rawurlencode($token) : ''),
                    'Current' => (int) $tenant->ID === $currentID,
                ];
            }
            return $list;
        });
    }
}
