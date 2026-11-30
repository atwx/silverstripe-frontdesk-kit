<?php

namespace Atwx\SilverstripeFrontdeskKitTests\Unit;

use Atwx\SilverstripeFrontdeskKit\Controller\FrontdeskController;
use Atwx\SilverstripeFrontdeskKit\Controller\ReportsController;
use Atwx\SilverstripeFrontdeskKit\Filter\DateRangeFilter;
use Atwx\SilverstripeFrontdeskKit\Filter\FilterCollection;
use Atwx\SilverstripeFrontdeskKit\Filter\SelectFilter;
use Atwx\SilverstripeFrontdeskKit\Model\ReportImport;
use Atwx\SilverstripeFrontdeskKit\Model\ReportImporter;
use Atwx\SilverstripeFrontdeskKit\Model\SavedListView;
use Atwx\SilverstripeFrontdeskKit\Search\SearchDefinition;
use Atwx\SilverstripeFrontdeskKit\Table\ColumnCollection;
use Atwx\SilverstripeFrontdeskKit\Table\ListView;
use SilverStripe\Control\HTTPRequest;
use SilverStripe\Control\HTTPResponse_Exception;
use SilverStripe\Control\Session;
use SilverStripe\Core\Config\Config;
use SilverStripe\Dev\SapphireTest;
use SilverStripe\Dev\TestOnly;
use SilverStripe\ORM\DataList;
use SilverStripe\ORM\DataObject;
use SilverStripe\ORM\FieldType\DBDatetime;
use SilverStripe\Security\Member;
use SilverStripe\Security\Security;
use SilverStripe\Security\SecurityToken;

class ReportsTestStage extends DataObject implements TestOnly
{
    private static string $table_name = 'FDK_ReportsTestStage';
    private static array $db = ['Title' => 'Varchar', 'Sort' => 'Int'];
}

class ReportsTestModel extends DataObject implements TestOnly
{
    private static string $table_name = 'FDK_ReportsTestModel';
    private static array $db = ['Name' => 'Varchar', 'Kind' => 'Varchar', 'Form' => 'Int', 'OutDate' => 'Date'];
    private static array $has_one = ['Stage' => ReportsTestStage::class];
}

class ReportsTestController extends FrontdeskController implements TestOnly
{
    private static string $managed_model = ReportsTestModel::class;
    private static string $url_segment = 'reports-people';
    private static string $title = 'People';

    public static bool $visible = true;

    public static bool $editor = false;

    public function canView($member = null): bool
    {
        return self::$visible;
    }

    public function canEdit($member = null): bool
    {
        return self::$editor;
    }

    /**
     * @return array<int, string>
     */
    public function names(): array
    {
        return $this->getQuery()->column('Name');
    }

    protected function defineColumns(): ColumnCollection
    {
        return ColumnCollection::create()
            ->make('Name', 'Name')->sortable()->end()
            ->make('Kind', 'Kind')->end()
            ->make('Form', 'Form')->sortable()->end()
            ->make('Stage.Title', 'Stage')->optional()->sortable('Stage.Sort')->end();
    }

    protected function defineFilters(): FilterCollection
    {
        return FilterCollection::create()
            ->add(SelectFilter::create('Kind', 'Kind')
                ->options(['a' => 'A', 'b' => 'B'])
                ->apply(fn (DataList $list, $value) => $list->filter('Kind', $value)))
            ->add(DateRangeFilter::create('OutDate', 'Out')->relative()
                ->apply(function (DataList $list, array $range) {
                    if ($range['from']) {
                        $list = $list->filter('OutDate:GreaterThanOrEqual', $range['from']);
                    }
                    return $range['to'] ? $list->filter('OutDate:LessThanOrEqual', $range['to']) : $list;
                }));
    }

    protected function defineSearch(): ?SearchDefinition
    {
        return SearchDefinition::create()->field('Name');
    }

    protected function defineExports(): array
    {
        return [\Atwx\SilverstripeFrontdeskKit\Table\Export::create('fees', 'Fees')->columns(['Name'])->views(['returners'])];
    }

    protected function defineListViews(): array
    {
        return [
            ListView::create('kind-a', 'Kind A')->filters(['Kind' => 'a']),
            ListView::create('returners', 'Returners')
                ->report('Placement')
                ->description('Out in the last 12 weeks')
                ->filters(['OutDate_Rel' => '-12w..1w'])
                ->groupBy('Form'),
            ListView::create('cleanup', 'Clean-up')->report('Data')->query(fn (DataList $list) => $list->filter('Kind', '')),
        ];
    }
}

class ReportsTest extends SapphireTest
{
    protected $usesDatabase = true;

    protected static $extra_dataobjects = [ReportsTestModel::class, ReportsTestStage::class];

    protected function setUp(): void
    {
        parent::setUp();
        DBDatetime::set_mock_now('2026-11-28 10:00:00');
        ReportsTestController::$visible = true;
        ReportsTestController::$editor = false;
        $rows = [
            ['Anna', 'a', 10, '2026-10-01'],
            ['Bert', 'b', 11, '2026-11-30'],
            ['Cleo', 'a', 10, '2025-01-01'],
            ['Dora', '', 11, '2026-09-10'],
            ['Emil', 'a', 10, null],
        ];
        foreach ($rows as [$name, $kind, $form, $out]) {
            ReportsTestModel::create(['Name' => $name, 'Kind' => $kind, 'Form' => $form, 'OutDate' => $out])->write();
        }
        $this->logInWithPermission('SOMETHING');
    }

    protected function tearDown(): void
    {
        DBDatetime::clear_mock_now();
        parent::tearDown();
    }

    private function controller(array $get = [], string $method = 'GET', array $post = []): ReportsTestController
    {
        $controller = ReportsTestController::create();
        $request = new HTTPRequest($method, 'reports-people', $get, $post);
        $request->setSession(new Session([SecurityToken::inst()->getName() => 'tok']));
        $controller->setRequest($request);
        return $controller;
    }

    private function save(ReportsTestController $controller): void
    {
        SecurityToken::enable();
        $controller->pushCurrent();
        try {
            $controller->saveview($controller->getRequest());
        } finally {
            $controller->popCurrent();
            SecurityToken::disable();
        }
    }

    /**
     * @return array<int, string>
     */
    private function sorted(array $names): array
    {
        sort($names);
        return $names;
    }

    public function testRelativePeriods(): void
    {
        $today = (int) strtotime('2026-11-28');
        $this->assertSame(['2026-09-05', '2026-12-05'], DateRangeFilter::resolve('-12w..1w', $today));
        $this->assertSame([null, '2027-02-27'], DateRangeFilter::resolve('..13w', $today));
        $this->assertSame(['2026-08-01', '2027-07-31'], DateRangeFilter::resolve('schoolyear', $today));
        Config::modify()->set(DateRangeFilter::class, 'school_year_start_month', 9);
        $this->assertSame(['2025-09-01', '2026-08-31'], DateRangeFilter::resolve('schoolyear-1', $today));
        $this->assertSame(['2026-09-01', '2027-08-31'], DateRangeFilter::resolve('schoolyear', (int) strtotime('2026-09-01')));
        $this->assertSame(['2025-09-01', '2026-08-31'], DateRangeFilter::resolve('schoolyear', (int) strtotime('2026-08-31')));
        $this->assertSame(['2025-01-01', '2025-12-31'], DateRangeFilter::resolve('year-1', $today));
        $this->assertNull(DateRangeFilter::resolve('soon', $today));
        $this->assertNull(DateRangeFilter::resolve('..', $today));

        $this->assertSame('last 12 weeks', DateRangeFilter::describeRelative('-12w..0d'));
        $this->assertSame('next 1 month', DateRangeFilter::describeRelative('0d..1m'));
        $this->assertSame('today − 12 weeks to today + 1 week', DateRangeFilter::describeRelative('-12w..1w'));
        $this->assertSame('until today + 13 weeks', DateRangeFilter::describeRelative('..13w'));
        $this->assertSame('last school year', DateRangeFilter::describeRelative('schoolyear-1'));
    }

    public function testRelativeFilterInTheRequestAndAsChip(): void
    {
        $controller = $this->controller(['OutDate_Rel' => '-12w..1w']);
        $this->assertSame(['Anna', 'Bert', 'Dora'], $this->sorted($controller->names()));
        $chip = $controller->ActiveFilterChips()->first();
        $this->assertSame('today − 12 weeks to today + 1 week', $chip->Value);
        $this->assertStringNotContainsString('OutDate_Rel', $chip->RemoveLink);

        $controller = $this->controller(['OutDate_Rel' => 'year-1']);
        $this->assertSame(['Cleo'], $controller->names(), 'calendar year 2025');
        $controller = $this->controller(['OutDate_From' => '2026-09-01', 'OutDate_To' => '2026-09-30']);
        $this->assertSame(['Dora'], $controller->names(), 'fixed dates as before');
        $controller = $this->controller(['OutDate_Rel' => 'bogus', 'OutDate_From' => '2026-09-01']);
        $this->assertSame(['Anna', 'Bert', 'Dora'], $this->sorted($controller->names()), 'invalid period: dates');
    }

    public function testRelativeFieldOffersPeriodsAndTheValueOfAView(): void
    {
        $field = $this->controller(['view' => 'returners'])->FilterForm()->Fields()->dataFieldByName('OutDate_Rel');
        $this->assertNotNull($field);
        $this->assertSame('-12w..1w', $field->getValue());
        $this->assertSame('today − 12 weeks to today + 1 week', $field->getSource()['-12w..1w']);
        $this->assertArrayHasKey('schoolyear', $field->getSource());
    }

    public function testReportsAreNotInTheBarButInTheMenu(): void
    {
        $controller = $this->controller();
        $this->assertSame(['All', 'Kind A'], $controller->ListViews()->column('Title'));
        $groups = $controller->ListReports();
        $this->assertSame(['Placement', 'Data'], $groups->column('Title'));
        $this->assertSame('Out in the last 12 weeks', $groups->first()->Reports->first()->Description);

        $controller = $this->controller(['view' => 'returners']);
        $this->assertSame(['All', 'Kind A', 'Returners'], $controller->ListViews()->column('Title'), 'current report shown');
        $this->assertTrue((bool) $controller->ListViews()->last()->Active);
        $this->assertSame('Out in the last 12 weeks', $controller->CurrentListViewDescription());
        $this->assertSame(['Anna', 'Bert', 'Dora'], $this->sorted($controller->names()));

        $html = (string) $controller->renderWith('Atwx\\SilverstripeFrontdeskKit\\Includes\\ListViews');
        $this->assertStringContainsString('fdk-reports-menu', $html);
        $this->assertStringContainsString('Out in the last 12 weeks', $html);
    }

    public function testGroupingByAViewWithCounts(): void
    {
        $controller = $this->controller(['view' => 'returners', 'OutDate_Rel' => '', 'filtered' => '1']);
        $rows = $controller->ItemRows();
        $this->assertSame(
            ['Anna', 'Cleo', 'Emil', 'Bert', 'Dora'],
            array_map(fn ($row) => $row->Record->Name, $rows->toArray()),
            'sorted by the group column first'
        );
        $this->assertSame(['10', null, null, '11', null], array_map(fn ($row) => $row->GroupTitle, $rows->toArray()));
        $this->assertSame([3, null, null, 2, null], array_map(fn ($row) => $row->GroupCount, $rows->toArray()));
    }

    public function testSaveUpdateAndPinReports(): void
    {
        $controller = $this->controller([], 'POST', [
            'SecurityID' => 'tok',
            'Title' => 'A by form',
            'Description' => 'Kind A, newest form first',
            'Query' => 'Kind=a&Query=an&sort=Form&dir=desc&OutDate_Rel=..1w&view=x',
            'GroupBy' => 'Kind',
        ]);
        $this->save($controller);
        $saved = SavedListView::get()->find('Title', 'A by form');
        $this->assertNotNull($saved);
        $this->assertFalse((bool) $saved->Pinned, 'not pinned by default');
        $this->assertSame('Kind=a&OutDate_Rel=..1w', $saved->FilterQuery, 'relative period stays relative');
        $this->assertSame(['an', '', 'Form', 'desc', 'Kind'], [
            $saved->Search, (string) $saved->SearchScope, $saved->SortColumn, $saved->SortDir, $saved->GroupBy,
        ]);

        $key = 'saved-' . $saved->ID;
        $this->assertSame(['All', 'Kind A'], $this->controller()->ListViews()->column('Title'));
        $reports = $this->controller()->ListReports();
        $this->assertSame('My reports', $reports->last()->Title);

        $controller = $this->controller(['view' => $key]);
        $this->assertSame(['Anna'], $controller->names(), 'filters, relative period and search');
        $this->assertSame('an', $controller->SearchBox()->Value);
        $this->assertSame($saved->ID, $controller->UpdatableListView()?->ID);
        $this->assertSame('desc', $controller->ColumnHeaders()->find('Title', 'Form')->SortDir);
        $controller = $this->controller(['view' => $key, 'Query' => '']);
        $this->assertSame(['Anna', 'Cleo'], $this->sorted($controller->names()), 'search of the request wins');

        // Update: pinned now, other filters
        $controller = $this->controller(['view' => $key], 'POST', [
            'SecurityID' => 'tok',
            'UpdateID' => (string) $saved->ID,
            'Title' => 'B only',
            'Pinned' => '1',
            'Query' => 'Kind=b',
        ]);
        $this->save($controller);
        $this->assertSame(1, SavedListView::get()->count());
        $saved = SavedListView::get()->byID($saved->ID);
        $this->assertSame(['B only', 'Kind=b', ''], [$saved->Title, $saved->FilterQuery, (string) $saved->Search]);
        $this->assertSame(['All', 'Kind A', 'B only'], $this->controller()->ListViews()->column('Title'));
    }

    public function testSavingFromACodeReportKeepsItsValues(): void
    {
        $controller = $this->controller(['view' => 'returners'], 'POST', [
            'SecurityID' => 'tok', 'Title' => 'Copy', 'Query' => 'view=returners', 'GroupBy' => 'Form',
        ]);
        $this->save($controller);
        $saved = SavedListView::get()->find('Title', 'Copy');
        $this->assertSame('OutDate_Rel=-12w..1w', $saved->FilterQuery);
        $this->assertSame('Form', $saved->GroupBy);

        $controller = $this->controller(['view' => 'returners'], 'POST', [
            'SecurityID' => 'tok', 'Title' => 'Narrowed', 'Query' => 'view=returners&Kind=a&filtered=1',
        ]);
        $this->save($controller);
        $this->assertSame('Kind=a', SavedListView::get()->find('Title', 'Narrowed')->FilterQuery, 'chosen filters win');
    }

    public function testOthersCannotUpdateAReport(): void
    {
        $foreign = SavedListView::create([
            'ListKey' => 'reports-people', 'Title' => 'Shared', 'Shared' => true, 'OwnerID' => 999, 'Pinned' => false,
        ]);
        $foreign->write();
        $controller = $this->controller(['view' => 'saved-' . $foreign->ID], 'POST', [
            'SecurityID' => 'tok', 'UpdateID' => (string) $foreign->ID, 'Title' => 'Mine now', 'Query' => '',
        ]);
        $this->assertNull($controller->UpdatableListView(), 'shared, but no editor');
        try {
            $this->save($controller);
            $this->fail('404 expected');
        } catch (HTTPResponse_Exception $e) {
            $this->assertSame(404, $e->getResponse()->getStatusCode());
        }
        $this->assertSame('Shared', SavedListView::get()->byID($foreign->ID)->Title);
        $this->assertSame('Shared reports', $this->controller()->ListReports()->last()->Title);
    }

    private function page(array $get = []): ReportsController
    {
        $page = ReportsController::create();
        $request = new HTTPRequest('GET', 'reports', $get);
        $request->setSession(new Session([]));
        $page->setRequest($request);
        return $page;
    }

    /**
     * @return array<int, string>
     */
    private function pageTitles(ReportsController $page): array
    {
        return array_map(fn ($row) => $row->Record->Title, $page->ItemRows()->toArray());
    }

    private function report(array $data): SavedListView
    {
        $report = SavedListView::create(array_merge(['ListKey' => 'reports-people', 'Pinned' => false], $data));
        $report->write();
        return $report;
    }

    public function testReportsPageIsAList(): void
    {
        $me = Security::getCurrentUser()->ID;
        $mine = $this->report(['Title' => 'Mine', 'OwnerID' => $me, 'Description' => 'Only forms', 'ReportGroup' => 'Placement']);
        $this->report(['Title' => 'Foreign private', 'OwnerID' => 999]);
        $this->report(['Title' => 'Foreign shared', 'OwnerID' => 999, 'Shared' => true]);
        $this->report(['Title' => 'Of a gone list', 'OwnerID' => $me, 'ListKey' => 'gone']);

        $page = $this->page();
        $this->assertSame(['Foreign shared', 'Mine'], $this->sorted($this->pageTitles($page)));
        $this->assertSame(['Placement', 'Without group'], array_values(array_filter($page->ItemRows()->column('GroupTitle'))), 'grouped by group');
        $this->assertStringContainsString('reports/open/' . $mine->ID, $page->ItemRows()->find('ID', $mine->ID)->Cells->first()->Link);
        $this->assertSame(['Mine'], $this->pageTitles($this->page(['Owner' => 'mine'])));
        $this->assertSame(['Foreign shared'], $this->pageTitles($this->page(['Owner' => 'shared'])));
        $this->assertSame(['Mine'], $this->pageTitles($this->page(['ReportGroup' => 'Placement'])));
        $this->assertSame(['Mine'], $this->pageTitles($this->page(['Query' => 'forms'])), 'search in the description');
        $this->assertSame('New report', $page->Actions()->first()->Title);

        $this->assertSame(['Returners', 'Clean-up'], $page->codeReportList()->filter('List', 'People')->column('Title'));
        $this->assertStringContainsString('Built-in reports', (string) $page->ListFooter());

        try {
            $this->page()->open(new HTTPRequest('GET', 'reports/open'));
        } catch (HTTPResponse_Exception $e) {
            $this->assertSame(404, $e->getResponse()->getStatusCode());
        }
        $request = new HTTPRequest('GET', 'reports/open/' . $mine->ID);
        $request->setRouteParams(['ID' => $mine->ID]);
        $response = $page->open($request);
        $this->assertStringContainsString('reports-people?view=saved-' . $mine->ID, $response->getHeader('Location'));

        $new = $this->page()->new(new HTTPRequest('GET', 'reports/new'));
        $this->assertStringContainsString('reports-people?newreport=1', (string) $new['Form']);

        ReportsTestController::$visible = false;
        $this->assertSame([], $this->pageTitles($this->page()), 'lists the member cannot see are left out');
        $this->logOut();
        $this->assertFalse($page->canView());
    }

    public function testEditingAndDeletingOnlyWhereAllowed(): void
    {
        $me = Security::getCurrentUser()->ID;
        $mine = $this->report(['Title' => 'Mine', 'OwnerID' => $me]);
        $shared = $this->report(['Title' => 'Foreign shared', 'OwnerID' => 999, 'Shared' => true]);

        $page = $this->page();
        $this->assertTrue($page->canManage($mine));
        $this->assertFalse($page->canManage($shared), 'shared, no editor of the list');
        $this->assertSame(['Edit', 'Open', 'Delete'], $this->actionLabels($page, $mine));
        $this->assertSame(['Open'], $this->actionLabels($page, $shared));
        $request = new HTTPRequest('GET', 'reports/edit/' . $shared->ID);
        $request->setRouteParams(['ID' => $shared->ID]);
        try {
            $page->edit($request);
            $this->fail('403 expected');
        } catch (HTTPResponse_Exception $e) {
            $this->assertSame(403, $e->getResponse()->getStatusCode());
        }

        ReportsTestController::$editor = true;
        $this->assertTrue($this->page()->canManage($shared), 'editors of the list, as before');
        Config::modify()->set(SavedListView::class, 'manage_permission', 'FDK_REPORTS_MANAGE');
        $this->assertFalse($this->page()->canManage($shared), 'with manage_permission only members with it');
        $this->assertTrue($this->page()->canManage($mine), 'own ones always');
        $this->logInWithPermission('FDK_REPORTS_MANAGE');
        $this->assertTrue($this->page()->canManage($shared));

        // The edit form: name, description, group, pinned, shared for editors
        $this->logInWithPermission('SOMETHING');
        $mine->OwnerID = Security::getCurrentUser()->ID;
        $mine->write();
        $request = new HTTPRequest('GET', 'reports/edit/' . $mine->ID);
        $request->setSession(new Session([]));
        $request->setRouteParams(['Action' => 'edit', 'ID' => $mine->ID]);
        $page = ReportsController::create();
        $page->setRequest($request);
        (new \ReflectionProperty($page, 'action'))->setValue($page, 'edit');
        $fields = $page->EditForm()->Fields()->dataFields();
        $this->assertSame(['Title', 'Description', 'ReportGroup', 'Pinned', 'Shared', 'ID', 'BackURL'], array_keys($fields));
    }

    /**
     * @return array<int, string>
     */
    private function actionLabels(ReportsController $page, SavedListView $report): array
    {
        $actions = $page->RowActionsFor($report);
        return array_merge($actions->DirectActions->column('Label'), $actions->DropdownActions->column('Label'));
    }

    public function testGroupInTheSaveDialogAndMenu(): void
    {
        $controller = $this->controller([], 'POST', [
            'SecurityID' => 'tok', 'Title' => 'Form 10', 'Query' => 'Kind=a', 'ReportGroup' => ' Placement ',
        ]);
        $this->save($controller);
        $saved = SavedListView::get()->find('Title', 'Form 10');
        $this->assertSame('Placement', $saved->ReportGroup);
        $groups = $this->controller()->ListReports();
        $this->assertSame(['Placement', 'Data'], $groups->column('Title'), 'joins the group of the code report');
        $this->assertSame(['Returners', 'Form 10'], $groups->first()->Reports->column('Title'));
        $this->report(['Title' => 'Other', 'OwnerID' => Security::getCurrentUser()->ID, 'ReportGroup' => 'Archive']);
        $this->assertSame(['Archive', 'Data', 'Placement'], $this->controller()->ListReportGroups()->column('Title'));
        $html = (string) $this->controller()->renderWith('Atwx\\SilverstripeFrontdeskKit\\Includes\\SaveViewDialog');
        $this->assertStringContainsString('name="ReportGroup"', $html);
        $this->assertStringContainsString('<option value="Archive">', $html);
    }

    public function testNewReportHint(): void
    {
        $controller = $this->controller(['newreport' => '1']);
        (new \ReflectionMethod($controller, 'noteNewReportRequest'))->invoke($controller);
        $this->assertTrue($controller->NewReportHint());
        $session = $controller->getRequest()->getSession();
        $other = $this->controller();
        $other->getRequest()->setSession($session);
        $this->assertTrue($other->NewReportHint(), 'stays while filtering');
        $html = (string) $other->renderWith('Atwx\\SilverstripeFrontdeskKit\\Includes\\ListViews');
        $this->assertStringContainsString('fdk-new-report-hint', $html);

        $save = $this->controller([], 'POST', ['SecurityID' => 'tok', 'Title' => 'New one', 'Query' => 'Kind=b']);
        $save->getRequest()->setSession($session);
        $session->set(SecurityToken::inst()->getName(), 'tok');
        $this->save($save);
        $this->assertFalse($other->NewReportHint(), 'gone after saving');
    }

    public function testSavedReportValuesOfCodeViews(): void
    {
        $controller = $this->controller();
        $values = $controller->savedReportValues(ListView::create('x', 'By form')->report('G')->sort('Form DESC')->columns(['Name', 'Nope']));
        $this->assertSame(['Form', 'desc', '["Name"]', 'G'], [$values['SortColumn'], $values['SortDir'], $values['Columns'], $values['ReportGroup']]);
        $this->assertFalse(ListView::create('a', 'A')->columns(['Name'])->hasOwnExportColumns(), 'columns() only');
        $this->assertFalse(ListView::create('b', 'B')->columns(['Name'])->exportColumns(['Name'])->hasOwnExportColumns());
        $this->assertTrue(ListView::create('c', 'C')->columns(['Name'])->exportColumns(['Name', 'Kind'])->hasOwnExportColumns());
        $this->expectException(\InvalidArgumentException::class);
        $controller->savedReportValues(ListView::create('y', 'By kind')->report()->sort('Kind ASC'));
    }

    public function testImportOfCodeReports(): void
    {
        $lines = ReportImporter::create()->import();
        $this->assertContains('imported: reports-people:returners "Returners"', $lines, 'no note on export columns');
        $this->assertContains(
            'skipped: reports-people:cleanup "Clean-up" – it has a query() of its own; use filters instead',
            $lines
        );
        $saved = SavedListView::get()->find('SourceKey', 'reports-people:returners');
        $this->assertNotNull($saved);
        $this->assertSame(
            ['Returners', 'Out in the last 12 weeks', 'Placement', 'OutDate_Rel=-12w..1w', 'Form', 0],
            [$saved->Title, $saved->Description, $saved->ReportGroup, $saved->FilterQuery, $saved->GroupBy, (int) $saved->OwnerID]
        );
        $this->assertTrue((bool) $saved->Shared);
        $this->assertFalse((bool) $saved->Pinned);

        // The code report is replaced by the saved one; old links open it
        $groups = $this->controller()->ListReports();
        $this->assertSame(['Data', 'Placement'], $this->sorted($groups->column('Title')));
        $placement = $groups->find('Title', 'Placement')->Reports;
        $this->assertSame(['Returners'], $placement->column('Title'));
        $this->assertTrue((bool) $placement->first()->Saved);
        $controller = $this->controller(['view' => 'returners']);
        $this->assertSame((int) $saved->ID, $this->currentSavedID($controller));
        $this->assertSame(['Anna', 'Bert', 'Dora'], $this->sorted($controller->names()));
        $this->assertNotContains('Returners', $this->page()->codeReportList()->column('Title'));

        $this->assertContains('already imported: reports-people:returners "Returners"', ReportImporter::create()->import());
        $this->assertSame(1, SavedListView::get()->filter('SourceKey', 'reports-people:returners')->count());

        // Deleted: does not come back, the code report stays hidden
        $saved->delete();
        ReportImporter::create()->import();
        $this->assertSame(0, SavedListView::get()->filter('SourceKey', 'reports-people:returners')->count());
        $this->assertSame(1, ReportImport::get()->filter('SourceKey', 'reports-people:returners')->count());
        $this->assertSame(['Data'], $this->controller()->ListReports()->column('Title'));
        $this->assertCount(5, $this->controller(['view' => 'returners'])->names(), 'old link: all records');
    }

    public function testGroupCountsByARelationAndByValue(): void
    {
        $open = ReportsTestStage::create(['Title' => 'Open', 'Sort' => 1]);
        $open->write();
        $done = ReportsTestStage::create(['Title' => 'Done', 'Sort' => 2]);
        $done->write();
        foreach (['Anna' => $open, 'Bert' => $done, 'Cleo' => $open, 'Dora' => $open] as $name => $stage) {
            $record = ReportsTestModel::get()->find('Name', $name);
            $record->StageID = $stage->ID;
            $record->write();
        }
        $saved = SavedListView::create([
            'ListKey' => 'reports-people', 'Title' => 'By stage', 'OwnerID' => Security::getCurrentUser()->ID,
            'GroupBy' => 'Stage.Title', 'SortColumn' => 'Stage.Title', 'SortDir' => 'asc',
        ]);
        $saved->write();
        $rows = $this->controller(['view' => 'saved-' . $saved->ID])->ItemRows();
        $groups = array_values(array_filter(array_map(
            fn ($row) => $row->GroupTitle !== null ? [$row->GroupTitle, $row->GroupCount] : null,
            $rows->toArray()
        )));
        $this->assertContains(['Open', 3], $groups, 'counted although grouped by a relation');
        $this->assertContains(['Done', 1], $groups);

        // A value function: counted by reading the records, up to the limit
        $controller = $this->controller();
        $columns = ColumnCollection::create()->groupBy('Name', '–', fn ($record) => strlen($record->Name) > 3 ? 'long' : 'short');
        $method = new \ReflectionMethod($controller, 'groupTitleCounts');
        $this->assertSame(['long' => 5], $method->invoke($controller, $columns, ReportsTestModel::get()));
        Config::modify()->set(ReportsTestController::class, 'group_count_limit', 3);
        $this->assertNull($method->invoke($controller, $columns, ReportsTestModel::get()), 'above the limit');
        $byStage = ColumnCollection::create()->groupBy('Stage.Title', 'none');
        $counts = $method->invoke($controller, $byStage, ReportsTestModel::get());
        ksort($counts);
        $this->assertSame(['Done' => 1, 'Open' => 3, 'none' => 1], $counts, 'relations always');
    }

    public function testExportsBoundToAnImportedReport(): void
    {
        $offered = function (array $get): array {
            $controller = $this->controller($get);
            $export = (new \ReflectionMethod($controller, 'currentExport'))->invoke($controller, 'fees');
            $saved = (new \ReflectionMethod($controller, 'savedExportsHere'))->invoke($controller);
            return [$export?->getKey(), array_map(fn ($e) => $e->Title, $saved)];
        };
        \Atwx\SilverstripeFrontdeskKit\Model\SavedExport::create([
            'ListKey' => 'reports-people', 'Title' => 'Fee list', 'OwnerID' => Security::getCurrentUser()->ID,
            'Columns' => '[{"name":"Name"}]', 'Views' => '["returners"]',
        ])->write();
        $this->assertSame(['fees', ['Fee list']], $offered(['view' => 'returners']), 'code report');
        $this->assertSame([null, []], $offered([]));

        ReportImporter::create()->import();
        $saved = SavedListView::get()->find('SourceKey', 'reports-people:returners');
        $this->assertSame(['fees', ['Fee list']], $offered(['view' => 'returners']), 'old link to the imported report');
        $this->assertSame(['fees', ['Fee list']], $offered(['view' => 'saved-' . $saved->ID]), 'the imported report');
        $this->assertSame([null, []], $offered(['view' => 'kind-a']));

        $controller = $this->controller();
        $views = (new \ReflectionMethod($controller, 'bindableViews'))->invoke($controller);
        $this->assertSame('Returners', $views['returners'], 'bound under the key of the code report');
        $this->assertArrayNotHasKey('saved-' . $saved->ID, $views);
    }

    private function currentSavedID(ReportsTestController $controller): ?int
    {
        $active = $controller->ListViews()->find('Active', true);
        return $active && str_starts_with((string) $active->Key, 'saved-') ? (int) substr($active->Key, 6) : null;
    }
}
