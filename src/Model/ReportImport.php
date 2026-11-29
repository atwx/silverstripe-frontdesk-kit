<?php

namespace Atwx\SilverstripeFrontdeskKit\Model;

use SilverStripe\ORM\DataObject;

/**
 * A report defined in code (ListView::report()) that was imported as a
 * SavedListView (ReportImporter). The row stays when the saved report is
 * deleted, so the import does not bring it back and the code report stays
 * hidden.
 *
 * @property ?string $SourceKey "<list key>:<view key>"
 * @property ?string $ListKey
 * @property ?string $ViewKey
 * @property int $SavedListViewID
 * @method SavedListView SavedListView()
 */
class ReportImport extends DataObject
{
    private static string $table_name = 'FDK_ReportImport';

    private static array $db = [
        'SourceKey' => 'Varchar(255)',
        'ListKey' => 'Varchar(100)',
        'ViewKey' => 'Varchar(150)',
    ];

    private static array $has_one = [
        'SavedListView' => SavedListView::class,
    ];

    private static array $indexes = [
        'SourceKey' => ['type' => 'unique', 'columns' => ['SourceKey']],
        'ListKey' => true,
    ];

    public static function sourceKey(string $listKey, string $viewKey): string
    {
        return $listKey . ':' . $viewKey;
    }

    /**
     * Imports of the lists, by view key: the ID of the saved report (0 when
     * it was deleted); for a key in several lists that of the first list.
     *
     * @param array<int, string> $listKeys
     * @return array<string, int>
     */
    public static function viewKeysOf(array $listKeys): array
    {
        if (!$listKeys) {
            return [];
        }
        $byList = [];
        foreach (self::get()->filter('ListKey', $listKeys) as $import) {
            $byList[(string) $import->ListKey][(string) $import->ViewKey] = (int) $import->SavedListViewID;
        }
        // The first list key wins (the list itself before the lists it extends)
        $result = [];
        foreach ($listKeys as $listKey) {
            $result += $byList[$listKey] ?? [];
        }
        return $result;
    }
}
