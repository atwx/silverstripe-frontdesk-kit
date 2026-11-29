<?php

namespace Atwx\SilverstripeFrontdeskKit\Model;

use SilverStripe\ORM\DataObject;
use SilverStripe\Security\Member;
use SilverStripe\Security\Permission;
use SilverStripe\Security\PermissionProvider;
use SilverStripe\Security\Security;

/**
 * A list view saved by a member ("report"): filter values, search, column
 * sort, grouping and columns of one list, personal or shared with everyone
 * who may see the list. Pinned ones are shown in the view bar; all are in
 * the menu "Reports" and on the reports page (ReportsController), grouped
 * by ReportGroup. Reports imported from code (ReportImporter) keep their
 * origin in SourceKey ("<list key>:<view key>").
 *
 * @property ?string $ListKey
 * @property ?string $Title
 * @property ?string $FilterQuery
 * @property ?string $Columns
 * @property bool $Shared
 * @property bool $Pinned
 * @property ?string $Description
 * @property ?string $Search
 * @property ?string $SearchScope
 * @property ?string $SortColumn
 * @property ?string $SortDir
 * @property ?string $GroupBy
 * @property ?string $ReportGroup
 * @property ?string $SourceKey
 * @property int $OwnerID
 * @method Member Owner()
 */
class SavedListView extends DataObject implements PermissionProvider
{
    private static string $table_name = 'FDK_SavedListView';

    private static array $db = [
        'ListKey' => 'Varchar(100)',
        'Title' => 'Varchar(255)',
        'FilterQuery' => 'Text',
        'Columns' => 'Text',
        'Shared' => 'Boolean',
        // Views saved before reports existed stay in the view bar
        'Pinned' => 'Boolean(1)',
        'Description' => 'Text',
        'Search' => 'Varchar(255)',
        'SearchScope' => 'Varchar(100)',
        'SortColumn' => 'Varchar(100)',
        'SortDir' => 'Varchar(4)',
        'GroupBy' => 'Varchar(100)',
        'ReportGroup' => 'Varchar(100)',
        'SourceKey' => 'Varchar(255)',
    ];

    private static array $has_one = [
        'Owner' => Member::class,
    ];

    private static array $indexes = [
        'ListKey' => true,
        'SourceKey' => true,
    ];

    /**
     * Permission needed to change and delete shared reports of others. ''
     * (default): members who may edit the list. A code such as 'ADMIN' or
     * 'FDK_REPORTS_MANAGE': only members with it (and the owner).
     */
    private static string $manage_permission = '';

    private static string $default_sort = 'Title ASC';

    /**
     * Views of a list the current member may use: own and shared ones.
     *
     * @return \SilverStripe\ORM\DataList<SavedListView>
     */
    public static function forList(string $listKey): \SilverStripe\ORM\DataList
    {
        $memberID = (int) Security::getCurrentUser()?->ID;
        return self::get()->filter('ListKey', $listKey)->filterAny([
            'OwnerID' => $memberID ?: -1,
            'Shared' => true,
        ]);
    }

    /**
     * Changed (updated, deleted) by its owner, shared ones also by members
     * who may edit the list, or, with config manage_permission, by members
     * with that permission.
     */
    public function canManageIn(bool $canEditList): bool
    {
        $member = Security::getCurrentUser();
        if (!$member) {
            return false;
        }
        if ((int) $this->OwnerID === (int) $member->ID) {
            return true;
        }
        if (!$this->Shared) {
            return false;
        }
        $permission = (string) static::config()->get('manage_permission');
        return $permission !== '' ? Permission::checkMember($member, $permission) : $canEditList;
    }

    /**
     * Group of the report in the menu and on the reports page: its own, else
     * "My reports" or "Shared reports".
     */
    public function reportGroupTitle(): string
    {
        if (trim((string) $this->ReportGroup) !== '') {
            return trim((string) $this->ReportGroup);
        }
        return $this->Shared
            ? _t(\Atwx\SilverstripeFrontdeskKit\Controller\FrontdeskController::class . '.REPORTS_SHARED', 'Shared reports')
            : _t(\Atwx\SilverstripeFrontdeskKit\Controller\FrontdeskController::class . '.REPORTS_OWN', 'My reports');
    }

    public function providePermissions(): array
    {
        return [
            'FDK_REPORTS_MANAGE' => [
                'name' => _t(self::class . '.PERMISSION_MANAGE', 'Change and delete shared reports of others'),
                'help' => _t(
                    self::class . '.PERMISSION_MANAGE_HELP',
                    'Only used when SavedListView.manage_permission is set to this code.'
                ),
                'category' => _t(
                    \Atwx\SilverstripeFrontdeskKit\Controller\FrontdeskController::class . '.PERMISSION_CATEGORY',
                    'Frontdesk Access'
                ),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function filterValues(): array
    {
        parse_str((string) $this->FilterQuery, $values);
        return $values;
    }

    /**
     * @return array<int, string>|null
     */
    public function columnNames(): ?array
    {
        $names = json_decode((string) $this->Columns, true);
        return is_array($names) && $names ? array_values(array_map('strval', $names)) : null;
    }
}
