<?php

namespace Atwx\SilverstripeFrontdeskKit\Tenancy;

use Atwx\Tenancy\Extension\TenantScopedExtension;
use Atwx\Tenancy\Model\Tenant;
use Atwx\Tenancy\TenantScope;
use SilverStripe\Core\ClassInfo;
use SilverStripe\Core\Injector\Injectable;
use SilverStripe\ORM\DataObject;
use SilverStripe\ORM\DB;

/**
 * Deletes a tenant with everything that belongs to it: the records of every class that is scoped to
 * tenants (TenantScopedExtension) go first, each deleted as a record of its own so that what it
 * cascades to goes too; then the tenant itself with its memberships and domains. An app that keeps
 * more per tenant (not scoped, e.g. sessions) hooks onBeforeDelete of Tenant.
 *
 * Irreversible: callers ask for a confirmation first (TenantManageController).
 */
class TenantEraser
{
    use Injectable;

    /**
     * @return int how many records were deleted besides the tenant
     */
    public function erase(Tenant $tenant): int
    {
        $count = 0;
        TenantScope::withoutScope(function () use ($tenant, &$count): void {
            $classes = array_values(array_filter(
                ClassInfo::subclassesFor(DataObject::class, false),
                fn (string $class) => $class !== Tenant::class
                    && !is_a($class, Tenant::class, true)
                    && (DataObject::has_extension($class, TenantScopedExtension::class)
                        || DataObject::has_extension($class, TenantSavedSettingsExtension::class))
                    && DB::get_schema()->hasTable(DataObject::getSchema()->tableName($class))
            ));
            // Several rounds: a record may be removed by what a record of another class cascades to,
            // and one that refers to another is deleted no matter the order.
            for ($round = 0; $round < 3; $round++) {
                $deleted = 0;
                foreach ($classes as $class) {
                    foreach ($class::get()->filter('TenantID', (int) $tenant->ID)->toArray() as $record) {
                        if ($record->exists()) {
                            $record->delete();
                            $deleted++;
                        }
                    }
                }
                $count += $deleted;
                if ($deleted === 0) {
                    break;
                }
            }
            $tenant->delete();
        });
        return $count;
    }
}
