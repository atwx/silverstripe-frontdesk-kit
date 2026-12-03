<?php

namespace Atwx\SilverstripeFrontdeskKit\Tenancy;

use Atwx\Tenancy\Model\Tenant;
use Atwx\Tenancy\TenantResolver;
use Atwx\Tenancy\TenantScope;
use SilverStripe\Core\Extension;
use SilverStripe\ORM\DataObject;
use SilverStripe\ORM\DataQuery;
use SilverStripe\ORM\Queries\SQLSelect;
use SilverStripe\Security\Security;

/**
 * Keeps settings members save in lists (saved views and reports, saved
 * exports, imported reports) inside the tenant they were saved in, so a
 * shared view of one tenant is never offered in another (docs/tenants.md).
 * Applied by _config/tenancy.yml when atwx/silverstripe-tenancy is installed.
 *
 * Unlike the tenancy module's TenantScopedExtension this does not fail closed
 * without a tenant: on a host without a current tenant, settings are saved
 * with TenantID 0 and only those are shown. Settings saved before this
 * extension existed (TenantID 0) are shown in a tenant only to their owner,
 * and move into that tenant when the owner saves them again.
 *
 * @property DataObject|TenantSavedSettingsExtension $owner
 * @property int $TenantID
 * @method Tenant Tenant()
 */
class TenantSavedSettingsExtension extends Extension
{
    private static array $has_one = [
        'Tenant' => Tenant::class,
    ];

    private static array $indexes = [
        'TenantID' => true,
    ];

    protected function augmentSQL(SQLSelect $query, ?DataQuery $dataQuery = null): void
    {
        if (TenantScope::isDisabled() || $dataQuery?->getQueryParam(TenantScope::QUERY_PARAM)) {
            return;
        }
        $class = $dataQuery?->dataClass() ?? get_class($this->owner);
        $schema = DataObject::getSchema();
        $table = $schema->tableForField($class, 'TenantID');
        if (!$table) {
            return;
        }
        $tenantID = TenantResolver::singleton()->currentID();
        $ownerTable = $tenantID ? $schema->tableForField($class, 'OwnerID') : null;
        if (!$ownerTable) {
            $query->addWhere(["\"$table\".\"TenantID\" = ?" => $tenantID]);
            return;
        }
        $memberID = (int) Security::getCurrentUser()?->ID;
        $query->addWhere([
            "(\"$table\".\"TenantID\" = ? OR (\"$table\".\"TenantID\" = 0 AND \"$ownerTable\".\"OwnerID\" = ?))"
                => [$tenantID, $memberID ?: -1],
        ]);
    }

    protected function onBeforeWrite(): void
    {
        if (!$this->owner->TenantID) {
            $this->owner->TenantID = TenantResolver::singleton()->currentID();
        }
    }
}
