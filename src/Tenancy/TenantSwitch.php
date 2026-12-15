<?php

namespace Atwx\SilverstripeFrontdeskKit\Tenancy;

use Atwx\Tenancy\Model\Tenant;
use Atwx\Tenancy\Model\TenantDomain;
use Atwx\Tenancy\Model\TenantMembership;
use Atwx\Tenancy\TenantResolver;
use Atwx\Tenancy\TenantScope;
use SilverStripe\Control\Controller;
use SilverStripe\Control\Director;
use SilverStripe\Core\Config\Configurable;
use SilverStripe\Core\Environment;
use SilverStripe\Core\Injector\Injectable;
use SilverStripe\Security\Member;
use SilverStripe\Security\Permission;
use SilverStripe\Security\Security;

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
    use Configurable;
    use Injectable;

    /**
     * The main site (no tenant's domain), where a tenant without a domain of
     * its own is chosen for the session; default: SS_BASE_URL. Used when the
     * member is on a tenant's domain, where the host decides the tenant.
     */
    private static string $main_url = '';

    /**
     * Roles that may create tenants and manage the tenants where they have
     * one of them (besides platform staff), e.g. ['admin'] in apps where
     * owners run a tenant but do not create new ones. Empty: ['owner'] (an
     * empty default, because config lists merge: a default ['owner'] could
     * not be replaced by ['admin'] in YAML).
     *
     * @var string[]
     */
    private static array $create_roles = [];

    /**
     * The role of the creator in a tenant they create.
     */
    private static string $creator_role = 'owner';

    /**
     * Roles of create_roles (never empty: 'owner' without configuration).
     *
     * @return string[]
     */
    public static function createRoles(): array
    {
        $roles = array_values(array_filter((array) static::config()->get('create_roles'), 'is_string'));
        return $roles ?: ['owner'];
    }

    public static function creatorRole(): string
    {
        return (string) static::config()->get('creator_role') ?: 'owner';
    }

    /**
     * Whether the member may create tenants (and manage their own): platform
     * staff, and members with one of create_roles in a tenant.
     */
    public static function canCreate(?Member $member = null): bool
    {
        $member ??= Security::getCurrentUser();
        // Without atwx/silverstripe-tenancy there are no tenants to create.
        if (!$member || !class_exists(Tenant::class)) {
            return false;
        }
        if (Tenant::isPlatformStaff($member)) {
            return true;
        }
        return (bool) TenantScope::withoutScope(fn () => TenantMembership::get()
            ->filter(['MemberID' => (int) $member->ID, 'Role' => static::createRoles()])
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
        // On a tenant's domain the session does not decide: choose on the main site.
        $main = '';
        $onDomain = $host !== ''
            && TenantScope::withoutScope(fn () => TenantDomain::get()->filter('Domain', $host)->exists());
        if ($onDomain) {
            $main = rtrim((string) (static::config()->get('main_url') ?: Environment::getEnv('SS_BASE_URL')), '/');
        }
        return TenantScope::withoutScope(function () use ($member, $staff, $currentID, $host, $main): array {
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
                        : ($main !== '' ? $main . '/' : '') . 'mandant/' . $tenant->ID,
                    'Current' => (int) $tenant->ID === $currentID,
                ];
            }
            return $list;
        });
    }
}
