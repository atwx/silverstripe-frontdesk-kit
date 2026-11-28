<?php

namespace Atwx\SilverstripeFrontdeskKitTests\Unit;

use Atwx\SilverstripeFrontdeskKit\Controller\FrontdeskController;
use Atwx\SilverstripeFrontdeskKit\Controller\FrontdeskSubController;
use Atwx\SilverstripeFrontdeskKit\Table\RecordAction;
use Atwx\SilverstripeFrontdeskKit\View\RecordPage;
use Atwx\SilverstripeFrontdeskKit\View\RecordPages;
use SilverStripe\Control\HTTPRequest;
use SilverStripe\Control\Session;
use SilverStripe\Core\Config\Config;
use SilverStripe\Dev\SapphireTest;
use SilverStripe\Dev\TestOnly;
use SilverStripe\Model\ArrayData;
use SilverStripe\Model\List\ArrayList;
use SilverStripe\ORM\DataList;
use SilverStripe\ORM\DataObject;

class SublistActionsTestModel extends DataObject implements TestOnly
{
    private static string $table_name = 'FDK_SublistActionsTestModel';
    private static array $db = ['Name' => 'Varchar'];
}

class SublistActionsLetters extends FrontdeskSubController implements TestOnly
{
    private static string $managed_model = SublistActionsTestModel::class;
    private static string $url_segment = 'letters';

    protected function getBaseQuery(): DataList
    {
        return SublistActionsTestModel::get();
    }
}

class SublistActionsProjectLetters extends SublistActionsLetters implements TestOnly
{
}

class SublistActionsSchools extends FrontdeskSubController implements TestOnly
{
    private static string $managed_model = SublistActionsTestModel::class;
    private static string $url_segment = 'schools';

    protected function getBaseQuery(): DataList
    {
        return SublistActionsTestModel::get();
    }
}

class SublistActionsTestController extends FrontdeskController implements TestOnly
{
    private static string $managed_model = SublistActionsTestModel::class;
    private static string $url_segment = 'sublist-actions';

    public bool $tabs = true;

    public function canView($member = null): bool
    {
        return true;
    }

    public function canEdit($member = null): bool
    {
        return true;
    }

    protected function defineRecordPages(DataObject $record): ?RecordPages
    {
        $pages = RecordPages::create()
            ->page(RecordPage::create('comments', 'Kommentare')->content(fn () => '<p>stream</p>'))
            ->page(RecordPage::create('mail', 'Korrespondenz')->content(fn () => '<p>letters</p>'));
        return $this->tabs ? $pages->layout('tabs') : $pages;
    }

    protected function defineRecordActions(DataObject $record): array
    {
        return [
            RecordAction::create('status', 'Status ändern'),
            RecordAction::create('letter', 'Schreiben erstellen')->sublist(SublistActionsLetters::class),
            RecordAction::create('mailing', 'Mail erstellen'),
            RecordAction::create('slip', 'Laufzettel')->pages('mail'),
            RecordAction::create('rare', 'Selten')->menu(),
        ];
    }

    protected function defineViewActions(DataObject $record): ArrayList
    {
        return ArrayList::create([
            ArrayData::create(['Title' => 'Schulen hinzufügen', 'Link' => 'add-schools', 'Sublist' => SublistActionsSchools::class]),
            ArrayData::create(['Title' => 'Ausdruck', 'Link' => 'print', 'Pages' => 'mail']),
            ArrayData::create(['Title' => 'Akte', 'Link' => 'file']),
        ]);
    }
}

class SublistActionsTest extends SapphireTest
{
    protected static $extra_dataobjects = [SublistActionsTestModel::class];

    private SublistActionsTestModel $record;

    protected function setUp(): void
    {
        parent::setUp();
        $this->record = SublistActionsTestModel::create(['Name' => 'Max']);
        $this->record->write();
        $this->logInWithPermission('ADMIN');
    }

    private function controller(): SublistActionsTestController
    {
        $controller = SublistActionsTestController::create();
        $request = new HTTPRequest('GET', 'sublist-actions');
        $request->setSession(new Session([]));
        $controller->setRequest($request);
        return $controller;
    }

    /**
     * @return array<string, mixed>
     */
    private function view(string $page, bool $tabs = true): array
    {
        $controller = $this->controller();
        $controller->tabs = $tabs;
        $request = new HTTPRequest('GET', 'sublist-actions/view/' . $this->record->ID . '/' . $page);
        $request->setRouteParams(['ID' => $this->record->ID, 'OtherID' => $page]);
        $request->setSession(new Session([]));
        $controller->setRequest($request);
        return $controller->view($request);
    }

    /**
     * @return array<string, array<int, string>>
     */
    private function placement(ArrayList $actions): array
    {
        $result = [];
        foreach (['InHeader', 'OnPage', 'InSublist', 'InMenu'] as $flag) {
            $result[$flag] = $actions->filter($flag, true)->column('Name');
        }
        return $result;
    }

    public function testTabsLayoutPlacesActionsInHeaderPageRowSublistAndMenu(): void
    {
        Config::modify()->set(SublistActionsTestController::class, 'record_action_sublists', [
            'mailing' => SublistActionsLetters::class,
        ]);
        $data = $this->view('mail');
        $this->assertSame([
            'InHeader' => ['status'],
            'OnPage' => ['slip'],
            'InSublist' => ['letter', 'mailing'],
            'InMenu' => ['rare'],
        ], $this->placement($data['RecordActions']), 'dialogs of all of them are on the page');
        $this->assertSame(['slip'], $data['PageRecordActions']->column('Name'));
        $this->assertSame(['Akte'], $data['ViewActions']->column('Title'), 'header: unbound links only');
        $this->assertSame(['Ausdruck'], $data['PageViewActions']->column('Title'));

        $html = (string) $this->controller()->customise($data)
            ->renderWith('Atwx\\SilverstripeFrontdeskKit\\Includes\\RecordTabsView');
        $header = substr($html, 0, (int) strpos($html, 'fdk-record-tabs'));
        $page = substr($html, (int) strpos($html, 'fdk-record-tablist'));
        $this->assertStringContainsString('Status ändern', $header);
        $this->assertStringNotContainsString('Laufzettel', $header);
        $this->assertStringNotContainsString('Schreiben erstellen', $html, 'in the sub-list head');
        $this->assertStringContainsString('fdk-page-row-actions', $page);
        $this->assertStringContainsString("fdk-record-action-slip", $page);
        $this->assertStringContainsString('href="print"', $page);

        $data = $this->view('comments');
        $this->assertSame([], $data['PageRecordActions']->column('Name'), 'other tab: no page row');
        $this->assertContains('letter', $data['RecordActions']->column('Name'), 'sub-list dialogs on every tab');
    }

    public function testSidebarLayoutKeepsPageActionsInTheHeader(): void
    {
        $data = $this->view('mail', false);
        $this->assertSame(['status', 'mailing', 'slip'], $data['RecordActions']->filter('InHeader', true)->column('Name'));
        $this->assertSame(['Ausdruck', 'Akte'], $data['ViewActions']->column('Title'));
    }

    public function testSublistHeadShowsItsActions(): void
    {
        $parent = $this->controller();
        $letters = SublistActionsProjectLetters::create()->setParentContext($parent, (int) $this->record->ID);
        $entries = $letters->ParentSublistActions();
        $this->assertSame(['Schreiben erstellen'], $entries->column('Label'), 'also for a subclass');
        $this->assertTrue((bool) $entries->first()->IsRecordAction);

        $schools = SublistActionsSchools::create()->setParentContext($parent, (int) $this->record->ID);
        $entries = $schools->ParentSublistActions();
        $this->assertSame(['Schulen hinzufügen'], $entries->column('Label'));
        $this->assertSame('add-schools', $entries->first()->Link);

        $html = (string) $letters->customise(['Items' => ArrayList::create()->setDataClass(SublistActionsTestModel::class)])
            ->renderWith('Atwx\\SilverstripeFrontdeskKit\\Includes\\SubListActions', ['Actions' => $letters->ParentSublistActions()]);
        $this->assertStringContainsString("document.getElementById('fdk-record-action-letter').showModal()", $html);
    }
}
