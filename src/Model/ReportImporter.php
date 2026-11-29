<?php

namespace Atwx\SilverstripeFrontdeskKit\Model;

use Atwx\SilverstripeFrontdeskKit\Controller\ReportsController;
use SilverStripe\Core\Injector\Injectable;

/**
 * Imports the reports defined in code (ListView::report()) of all lists of
 * the reports page as shared saved reports (SavedListView), so they can be
 * changed and deleted there. Each code report is imported once
 * (ReportImport, key "<list key>:<view key>"); afterwards the code report
 * is hidden and old links ?view=<key> open the saved report. A deleted
 * imported report does not come back. Reports with a query() of their own
 * (or a sort() that is no sortable column) are skipped.
 */
class ReportImporter
{
    use Injectable;

    /**
     * @return array<int, string> one line per code report
     */
    public function import(int $ownerID = 0, bool $dryRun = false): array
    {
        $lines = [];
        foreach (ReportsController::reportControllerClasses() as $class) {
            $controller = ReportsController::makeListController($class);
            $listKey = $controller->ReportListKey();
            foreach ($controller->codeReports() as $view) {
                $sourceKey = ReportImport::sourceKey($listKey, $view->getKey());
                $label = sprintf('%s "%s"', $sourceKey, $view->getTitle());
                if (ReportImport::get()->filter('SourceKey', $sourceKey)->exists()) {
                    $lines[] = 'already imported: ' . $label;
                    continue;
                }
                try {
                    $values = $controller->savedReportValues($view);
                } catch (\InvalidArgumentException $e) {
                    $lines[] = 'skipped: ' . $label . ' – ' . $e->getMessage();
                    continue;
                }
                if ($view->getExportColumns() !== null) {
                    $label .= ' (its export columns are not kept)';
                }
                if (!$dryRun) {
                    $saved = SavedListView::create(array_merge($values, [
                        'Shared' => true,
                        'OwnerID' => $ownerID,
                        'SourceKey' => $sourceKey,
                    ]));
                    $saved->write();
                    ReportImport::create([
                        'SourceKey' => $sourceKey,
                        'ListKey' => $listKey,
                        'ViewKey' => $view->getKey(),
                        'SavedListViewID' => $saved->ID,
                    ])->write();
                }
                $lines[] = ($dryRun ? 'would import: ' : 'imported: ') . $label;
            }
        }
        return $lines;
    }
}
