<?php

namespace Atwx\SilverstripeFrontdeskKit\Controller;

use Atwx\SilverstripeFrontdeskKit\Filter\FilterCollection;
use Atwx\SilverstripeFrontdeskKit\Filter\SelectFilter;
use Atwx\SilverstripeFrontdeskKit\Model\SavedListView;
use Atwx\SilverstripeFrontdeskKit\Search\SearchDefinition;
use Atwx\SilverstripeFrontdeskKit\Table\ColumnCollection;
use Atwx\SilverstripeFrontdeskKit\Table\RowAction;
use SilverStripe\Control\Controller;
use SilverStripe\Control\HTTPRequest;
use SilverStripe\Control\HTTPResponse;
use SilverStripe\Core\ClassInfo;
use SilverStripe\Forms\CheckboxField;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\LiteralField;
use SilverStripe\Forms\TextareaField;
use SilverStripe\Forms\TextField;
use SilverStripe\Model\ArrayData;
use SilverStripe\Model\List\ArrayList;
use SilverStripe\ORM\DataList;
use SilverStripe\ORM\DataObject;
use SilverStripe\ORM\FieldType\DBHTMLText;
use SilverStripe\Security\Security;

/**
 * Page "Reports" (route reports): a list of the saved reports (SavedListView)
 * of all lists the member may see, own and shared ones, with search,
 * filters (list, group, mine/shared), editing and deleting where allowed
 * (SavedListView::canManageIn()). "New report" leads into a list to filter
 * and save. Reports defined in code that were not imported (ReportImporter,
 * sake tasks:import-reports) are shown below the list. Lists leave with
 * config reports: false. Add it to the navigation like any list (segment
 * 'reports').
 */
class ReportsController extends FrontdeskController
{
    private static string $managed_model = SavedListView::class;

    private static string $url_segment = 'reports';

    private static string $title = 'Berichte';

    private static bool $allow_add = false;

    private static bool $global_search = false;

    private static bool $reports = false;

    private static bool $recent_views = false;

    private static bool $column_choice = false;

    private static array $allowed_actions = ['open', 'new'];

    /**
     * @var array<string, FrontdeskController>|null
     */
    private ?array $controllersByKey = null;

    public function init()
    {
        parent::init();
        $this->templates['new'] = [static::class . '_edit', FrontdeskController::class . '_edit', 'Page'];
    }

    public function canView($member = null): bool
    {
        return (bool) ($member ?: Security::getCurrentUser());
    }

    /**
     * Every member may edit their reports here; each report is checked on
     * its own (canManage()).
     */
    public function canEdit($member = null): bool
    {
        return $this->canView($member);
    }

    public function canSaveListViews(): bool
    {
        return false;
    }

    public function Link($action = null): string
    {
        return Controller::join_links('reports', $action);
    }

    public function Title(): string
    {
        return _t(FrontdeskController::class . '.REPORTS', 'Reports');
    }

    public function Actions(): ArrayList
    {
        $actions = ArrayList::create();
        if ($this->reportControllers()) {
            $actions->push(ArrayData::create([
                'Title' => _t(FrontdeskController::class . '.REPORT_NEW', 'New report'),
                'Primary' => true,
                'Link' => $this->Link('new'),
            ]));
        }
        return $actions;
    }

    protected function getBaseList(): DataList
    {
        $memberID = (int) Security::getCurrentUser()?->ID;
        return SavedListView::get()
            ->filter('ListKey', array_keys($this->reportControllers()) ?: ['-'])
            ->filterAny(['OwnerID' => $memberID ?: -1, 'Shared' => true])
            ->sort(['ListKey' => 'ASC', 'Title' => 'ASC']);
    }

    protected function defineColumns(): ColumnCollection
    {
        return ColumnCollection::create()
            ->groupBy('ReportGroup', _t(self::class . '.NO_GROUP', 'Without group'))
            ->make('Title', _t(FrontdeskController::class . '.VIEW_TITLE', 'Name'))->link('open/{ID}')->sortable()->end()
            ->make('ListKey', _t(self::class . '.COLUMN_LIST', 'List'))
                ->format(fn ($value, SavedListView $report) => $this->listTitle($report))->end()
            ->make('ReportGroup', _t(FrontdeskController::class . '.VIEW_REPORT_GROUP', 'Group'))->sortable()->end()
            ->make('Description', _t(FrontdeskController::class . '.VIEW_DESCRIPTION', 'Description'))->end()
            ->make('Shared', _t(FrontdeskController::class . '.VIEW_SHARED', 'For everyone'))->end()
            ->make('Owner.Name', _t(self::class . '.COLUMN_OWNER', 'Created by'))
                ->format(fn ($value, SavedListView $report) => $report->OwnerID ? (string) $report->Owner()->getName() : '')->end()
            ->make('LastEdited', _t(self::class . '.COLUMN_EDITED', 'Changed'))->sortable()
                ->format(fn ($value) => $value ? date('d.m.Y H:i', (int) strtotime((string) $value)) : '')->end();
    }

    protected function defineSearch(): ?SearchDefinition
    {
        return SearchDefinition::create()->field('Title', 2)->field('Description');
    }

    protected function defineFilters(): FilterCollection
    {
        $lists = [];
        foreach ($this->reportControllers() as $key => $controller) {
            $lists[$key] = $controller->Title();
        }
        $groups = [];
        foreach ($this->getBaseList()->exclude('ReportGroup', ['', null])->column('ReportGroup') as $group) {
            $groups[(string) $group] = (string) $group;
        }
        ksort($groups, SORT_NATURAL | SORT_FLAG_CASE);
        $memberID = (int) Security::getCurrentUser()?->ID;
        return FilterCollection::create()
            ->add(SelectFilter::create('ListKey', _t(self::class . '.COLUMN_LIST', 'List'))
                ->options($lists)
                ->apply(fn (DataList $list, $value) => $list->filter('ListKey', (string) $value)))
            ->add(SelectFilter::create('ReportGroup', _t(FrontdeskController::class . '.VIEW_REPORT_GROUP', 'Group'))
                ->options($groups)
                ->apply(fn (DataList $list, $value) => $list->filter('ReportGroup', (string) $value)))
            ->add(SelectFilter::create('Owner', _t(self::class . '.FILTER_OWNER', 'Reports'))
                ->options([
                    'mine' => _t(self::class . '.FILTER_MINE', 'Mine'),
                    'shared' => _t(self::class . '.FILTER_SHARED', 'Shared'),
                ])
                ->apply(fn (DataList $list, $value) => $value === 'mine'
                    ? $list->filter('OwnerID', $memberID ?: -1)
                    : $list->filter('Shared', true)));
    }

    protected function defineRowActions(DataObject $record): array
    {
        $actions = [RowAction::link(_t(self::class . '.ACTION_OPEN', 'Open'), $this->Link('open/' . $record->ID))];
        if ($record instanceof SavedListView && $this->canManage($record)) {
            $actions[] = RowAction::edit($this->Link('edit/' . $record->ID));
            $actions[] = RowAction::delete($this->Link('delete/' . $record->ID));
        }
        return $actions;
    }

    protected function formFields(FieldList $fields): FieldList
    {
        $id = (int) $this->currentRecordID();
        $report = $id ? $this->getBaseList()->byID($id) : null;
        $controller = $report ? ($this->reportControllers()[(string) $report->ListKey] ?? null) : null;
        $groups = [];
        foreach ($controller ? $controller->ListReportGroups() : [] as $group) {
            $groups[] = '<option value="' . htmlspecialchars((string) $group->Title, ENT_QUOTES) . '"></option>';
        }
        $result = FieldList::create(
            TextField::create('Title', _t(FrontdeskController::class . '.VIEW_TITLE', 'Name'))->setAttribute('required', 'required'),
            TextareaField::create('Description', _t(FrontdeskController::class . '.VIEW_DESCRIPTION', 'Description'))->setRows(2),
            TextField::create('ReportGroup', _t(FrontdeskController::class . '.VIEW_REPORT_GROUP', 'Group'))
                ->setMaxLength(100)
                ->setAttribute('list', 'fdk-report-groups-edit'),
            LiteralField::create('ReportGroupChoices', '<datalist id="fdk-report-groups-edit">' . implode('', $groups) . '</datalist>'),
            CheckboxField::create('Pinned', _t(FrontdeskController::class . '.VIEW_PINNED', 'Show in the view bar'))
        );
        if ($controller && $controller->CanShareListViews()) {
            $result->push(CheckboxField::create('Shared', _t(FrontdeskController::class . '.VIEW_SHARED', 'For everyone')));
        }
        return $result;
    }

    protected function hiddenFields(DataObject $record): array
    {
        return ['ListKey', 'FilterQuery', 'Columns', 'Search', 'SearchScope', 'SortColumn', 'SortDir', 'GroupBy', 'SourceKey', 'OwnerID'];
    }

    protected function beforeWrite(DataObject $item, array $data): void
    {
        if (trim((string) $item->Title) === '') {
            // The name stays when it was emptied
            $item->Title = (string) SavedListView::get()->byID($item->ID)?->Title;
        }
        $item->ReportGroup = mb_substr(trim((string) $item->ReportGroup), 0, 100);
    }

    /**
     * Reports are changed and deleted only by those who may (canManage()).
     */
    protected function findRecord(int $id, string $permission = 'canView'): ?DataObject
    {
        $report = $id ? $this->getBaseList()->byID($id) : null;
        if ($report && $permission !== 'canView' && !$this->canManage($report)) {
            $this->httpError(403);
        }
        return $report;
    }

    public function canManage(SavedListView $report): bool
    {
        $controller = $this->reportControllers()[(string) $report->ListKey] ?? null;
        return $controller !== null && $report->canManageIn($controller->canEdit());
    }

    /**
     * Opens a report in its list.
     */
    public function open(HTTPRequest $request): HTTPResponse
    {
        $report = $this->getBaseList()->byID((int) $request->param('ID'));
        $controller = $report ? ($this->reportControllers()[(string) $report->ListKey] ?? null) : null;
        if (!$report || !$controller) {
            return $this->httpError(404);
        }
        return $this->redirect($controller->Link() . '?view=saved-' . $report->ID);
    }

    public function view(HTTPRequest $request)
    {
        return $this->open($request);
    }

    /**
     * "New report": the lists to start from; the list then shows a hint to
     * filter and save (?newreport=1).
     *
     * @return array<string, mixed>|HTTPResponse
     */
    public function new(HTTPRequest $request)
    {
        $lists = ArrayList::create();
        foreach ($this->reportControllers() as $controller) {
            if ($controller->canSaveListViews()) {
                $lists->push(ArrayData::create([
                    'Title' => $controller->Title(),
                    'Link' => $controller->Link() . '?newreport=1',
                ]));
            }
        }
        $data = [
            'Title' => _t(FrontdeskController::class . '.REPORT_NEW', 'New report'),
            'Lists' => $lists,
        ];
        $content = $this->customise($data)->renderWith('Atwx\\SilverstripeFrontdeskKit\\Includes\\ReportNewChoice');
        if ($this->isHtmxRequest()) {
            return $this->renderPartial('Atwx\\SilverstripeFrontdeskKit\\Includes\\ReportNewChoice', $data);
        }
        return ['Title' => $data['Title'], 'Form' => $content, 'Actions' => false];
    }

    /**
     * Reports defined in code that were not imported (not editable), below
     * the list.
     */
    public function ListFooter(): ?DBHTMLText
    {
        $reports = $this->codeReportList();
        if (!$reports->count()) {
            return null;
        }
        return $this->customise(['CodeReports' => $reports])
            ->renderWith('Atwx\\SilverstripeFrontdeskKit\\Includes\\ReportsCodeList');
    }

    /**
     * Code reports of all lists (not imported): List, Title, Description,
     * Group, Link.
     *
     * @return ArrayList<ArrayData>
     */
    public function codeReportList(): ArrayList
    {
        $result = ArrayList::create();
        foreach ($this->reportControllers() as $controller) {
            foreach ($controller->ListReports() as $group) {
                foreach ($group->Reports as $report) {
                    if (!$report->Saved) {
                        $result->push(ArrayData::create([
                            'List' => $controller->Title(),
                            'Title' => $report->Title,
                            'Description' => $report->Description,
                            'Group' => $group->Title,
                            'Link' => $report->Link,
                        ]));
                    }
                }
            }
        }
        return $result;
    }

    private function listTitle(SavedListView $report): string
    {
        $controller = $this->reportControllers()[(string) $report->ListKey] ?? null;
        return $controller ? $controller->Title() : (string) $report->ListKey;
    }

    /**
     * The lists the member may see, by report list key.
     *
     * @return array<string, FrontdeskController>
     */
    public function reportControllers(): array
    {
        if ($this->controllersByKey === null) {
            $this->controllersByKey = [];
            $session = $this->getRequest()->hasSession() ? $this->getRequest()->getSession() : null;
            foreach (static::reportControllerClasses() as $class) {
                $controller = static::makeListController($class, $session);
                if ($controller->canView()) {
                    $this->controllersByKey[$controller->ReportListKey()] = $controller;
                }
            }
            uasort($this->controllersByKey, fn ($a, $b) => strcmp($a->Title(), $b->Title()));
        }
        return $this->controllersByKey;
    }

    /**
     * Classes of the lists with reports (FrontdeskControllers with a
     * url_segment, not reports: false); of controllers for the same model,
     * the most general one.
     *
     * @return array<int, class-string<FrontdeskController>>
     */
    public static function reportControllerClasses(): array
    {
        $classes = [];
        foreach (ClassInfo::subclassesFor(FrontdeskController::class, false) as $class) {
            if (is_a($class, FrontdeskSubController::class, true) || is_a($class, self::class, true)
                || (new \ReflectionClass($class))->isAbstract()) {
                continue;
            }
            if (!$class::config()->get('url_segment') || $class::config()->get('reports') === false) {
                continue;
            }
            $classes[] = $class;
        }
        $result = [];
        foreach ($classes as $class) {
            foreach ($classes as $other) {
                if ($class !== $other && is_subclass_of($class, $other)
                    && $class::config()->get('managed_model') === $other::config()->get('managed_model')) {
                    continue 2;
                }
            }
            $result[] = $class;
        }
        return $result;
    }

    /**
     * @param class-string<FrontdeskController> $class
     */
    public static function makeListController(string $class, ?\SilverStripe\Control\Session $session = null): FrontdeskController
    {
        $controller = $class::create();
        $request = new HTTPRequest('GET', (string) $class::config()->get('url_segment'));
        $request->setSession($session ?? new \SilverStripe\Control\Session([]));
        $controller->setRequest($request);
        return $controller;
    }
}
