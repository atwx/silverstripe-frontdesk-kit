<?php

namespace Atwx\SilverstripeFrontdeskKit\Controller;

use Atwx\SilverstripeFrontdeskKit\Security\FrontdeskErrorExtension;
use Atwx\SilverstripeFrontdeskKit\Navigation\FrontdeskNavigation;
use Atwx\SilverstripeFrontdeskKit\Filter\FilterCollection;
use Atwx\SilverstripeFrontdeskKit\Filter\TreeFilter;
use Atwx\SilverstripeFrontdeskKit\Catalog\CatalogFields;
use Atwx\SilverstripeFrontdeskKit\Catalog\Catalogs;
use Atwx\SilverstripeFrontdeskKit\Forms\FieldLayout;
use Atwx\SilverstripeFrontdeskKit\Forms\FileUploadField;
use Atwx\SilverstripeFrontdeskKit\Forms\RecordFieldNames;
use Atwx\SilverstripeFrontdeskKit\Forms\RecordFiles;
use Atwx\SilverstripeFrontdeskKit\Forms\SearchableDropdownField;
use Atwx\SilverstripeFrontdeskKit\Model\RecentView;
use Atwx\SilverstripeFrontdeskKit\Table\BulkAction;
use Atwx\SilverstripeFrontdeskKit\Table\ColumnCollection;
use Atwx\SilverstripeFrontdeskKit\Table\Export;
use Atwx\SilverstripeFrontdeskKit\Table\RecordAction;
use Atwx\SilverstripeFrontdeskKit\Table\RowAction;
use Atwx\SilverstripeFrontdeskKit\View\FrontdeskToast;
use Atwx\SilverstripeFrontdeskKit\View\RecordPage;
use Atwx\SilverstripeFrontdeskKit\View\ViewRow;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Atwx\SilverstripeFrontdeskKit\Export\XlsxStream;
use SilverStripe\Assets\File;
use SilverStripe\Control\Controller;
use SilverStripe\Control\Director;
use SilverStripe\Control\HTTPRequest;
use SilverStripe\Control\HTTPResponse;
use SilverStripe\Core\ClassInfo;
use SilverStripe\Core\Validation\ValidationResult;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\Form;
use SilverStripe\Forms\FormAction;
use SilverStripe\Forms\HiddenField;
use SilverStripe\Forms\LiteralField;
use SilverStripe\Forms\Validation\RequiredFieldsValidator;
use SilverStripe\i18n\i18n;
use SilverStripe\Model\List\ArrayList;
use SilverStripe\Model\ArrayData;
use SilverStripe\Model\List\PaginatedList;
use SilverStripe\ORM\DataList;
use SilverStripe\ORM\DataObject;
use SilverStripe\ORM\FieldType\DBHTMLText;
use SilverStripe\Security\Member;
use SilverStripe\Security\Permission;
use SilverStripe\Security\PermissionProvider;
use SilverStripe\Security\Security;
use SilverStripe\Security\SecurityToken;

class FrontdeskController extends Controller implements PermissionProvider
{
    use RecordActionsTrait;
    use RecordPagesTrait;
    use ListViewsTrait;
    use ListSearchTrait;
    use RecordMoreMenuTrait;
    use SavedExportsTrait;

    private static $managed_model = null;
    private static $url_segment = null;
    private static $title = '';
    private static $logo = null; // Configured via YAML; read by FrontdeskTemplateProvider
    private static $page_length = 30;

    /**
     * "Recently viewed": true notes every view of a record page per member and
     * offers the list view "Zuletzt angesehen"; a number also sets how many
     * records of this type are kept per member (default
     * RecentView.max_per_class). See docs/recent-views.md.
     *
     * @var bool|int
     */
    private static $recent_views = false;

    /**
     * With recent_views: the list shows the member's recently viewed records
     * first, then the rest in the default sort (unless a column sort or a
     * list view is chosen).
     */
    private static bool $recent_first = false;

    /**
     * Key of the list view the list opens with (e.g. 'recent'); '' = all.
     * "All" is then reached with ?view=all. See docs/list-views.md.
     */
    private static string $default_list_view = '';

    /**
     * The timeline on a page of its own (view/<ID>/<timeline_page_segment>),
     * reached through "History" in the "⋯" menu of the record header; the
     * record view without record pages then leaves out its timeline.
     */
    private static bool $timeline_page = false;

    /**
     * Exports set up by members (menu "Export ▾", page savedexports), for
     * members with the permission <prefix>_EXPORT.
     */
    private static bool $saved_exports = true;

    /**
     * Exports with at least this many rows are written as a stream (OpenSpout),
     * row by row and loaded in chunks of export_chunk_size: memory stays the same
     * whatever the size (PhpSpreadsheet keeps every cell in memory, about 1 KB
     * each, and runs out of memory at a few thousand rows under a limit of 128M).
     * The hook updateSpreadsheet only applies to smaller exports. 0: never.
     */
    private static int $export_stream_rows = 1000;

    private static int $export_chunk_size = 500;

    private static string $timeline_page_segment = 'history';

    /**
     * Record actions and view actions (by name) shown in the "⋯" menu of the
     * record header instead of as buttons, e.g. ['flowdocument' => 'more'].
     *
     * @var array<string, string>
     */
    private static array $record_action_menu = [];

    /**
     * Request var of the free-text search (defineSearch()); the search area
     * is <search_param>_Scope.
     */
    private static string $search_param = 'Query';

    /**
     * Compact list toolbar: search field, view select, button "Filter (n)"
     * and a filter panel (a drawer on phones) with the active and suggested
     * filters and "Add filter". Off: the filter bar with all filters.
     */
    private static bool $filter_panel = false;

    /**
     * Views in the toolbar (filter_panel): 'select' (default, a select
     * "View" behind search and filter button) or 'tabs' (a row of tabs above
     * the toolbar with "Reports", "Save view" and "Columns" on its right; the
     * filter button then reads "Add filter").
     */
    private static string $list_views_style = 'select';

    /**
     * Grouped lists (ColumnCollection::groupBy(), ListView::groupBy()) not
     * grouped by a database field count their groups by reading the records,
     * up to this many (above: no counts). Groupings by a field or a has_one
     * relation ("Status.Title") are always counted.
     */
    private static int $group_count_limit = 2000;

    /**
     * Text of the filter button of the toolbar ('' = by list_views_style:
     * "Filter" or, with tabs, "Add filter").
     */
    private static string $filter_button_label = '';

    /**
     * Filters shown in the panel even without a value (filter names).
     *
     * @var array<int, string>
     */
    private static array $suggested_filters = [];

    /**
     * Global search (GlobalSearch): this list takes part when it has a
     * search (false: never); groups with lower numbers come first.
     */
    private static bool $global_search = true;

    private static int $global_search_sort = 100;

    /**
     * The overlay of the global search in the header (Includes/SearchOverlay),
     * opened by a navigation entry with open_search: true and the key "/".
     */
    private static bool $search_overlay = false;

    /**
     * The links Users, Groups and Settings in the user menu of the header.
     * false: an app shows them elsewhere, e.g. in an admin submenu of
     * main_navigation (users, groups, site-config).
     */
    private static bool $user_menu_admin_links = true;

    /**
     * "My settings" in the user menu of the header: the member's settings page
     * with the theme toggle (the kit's PreferencesController by default).
     * Empty: no entry, e.g. for an app with a settings page of its own elsewhere.
     */
    private static string $preferences_link = 'preferences';

    /**
     * Text next to the logo in the header (and on the log in page), e.g. the
     * app's name beside the company logo. Styled by .fdk-header-logo-title.
     */
    private static string $logo_title = '';

    /**
     * Template of a hit of this list in the global search (default
     * Includes/SearchHit) and of its group (Includes/SearchGroup).
     */
    private static string $search_hit_template = '';

    private static string $search_group_template = '';

    /**
     * Main navigation entries, keyed by arbitrary identifier, in the header
     * (horizontal on large screens, in the burger menu on small ones). Entry
     * keys: title, segment, link, controller, permission, badge, default; see
     * FrontdeskNavigation.
     */
    private static $main_navigation = [];

    /**
     * Record actions per record page (defineRecordPages()): action name =>
     * page segment or list of segments. Actions not listed (and without
     * RecordAction::pages()) are shown on every page.
     *
     *   record_action_pages:
     *     flowstatus: 'status'
     *     flowdocument: ['letters', 'status']
     */
    private static array $record_action_pages = [];

    /**
     * Record actions and view actions (by their name) shown in the head of a
     * sub-list instead of the record header:
     *
     *   record_action_sublists:
     *     flowdocument: 'Atwx\Flow\Controller\CaseDocumentSubController'
     *
     * @var array<string, string>
     */
    private static array $record_action_sublists = [];


    /**
     * Further entries (administration, settings), same keys as main_navigation:
     * in the user menu on large screens and in the burger menu on small ones.
     */
    private static $secondary_navigation = [];

    /**
     * When true, records are checked with their own canView/canEdit/canDelete/
     * canCreate before they are shown, edited, saved or deleted. Off by default
     * for backwards compatibility; recommended for new projects.
     */
    private static $check_record_permissions = false;

    /**
     * "Spalten" menu above the list: members choose the shown columns (see
     * columnChoiceKey(), columnChoiceShared(), choosableColumns()).
     */
    private static $column_choice = true;

    /**
     * When true, sub-controllers are shown as tabs of the record (each one a
     * full list page with filters, bulk actions and export) instead of inline
     * sublists below the record view. The record view becomes the first tab.
     */
    private static $sub_controller_tabs = false;

    /**
     * Whether the delete action accepts GET requests. The built-in UI deletes via
     * HTMX DELETE; disable this to protect against CSRF via links.
     */
    private static $allow_get_delete = true;

    /**
     * Set to false for lists whose records are created elsewhere (no "New",
     * the add action answers 403).
     */
    private static $allow_add = true;

    /**
     * A toast after the standard save and delete ("Leaderboard „Highscore“
     * saved."); see recordToast() and docs/toasts.md. The page needs the
     * FrontdeskToasts include to show it.
     */
    private static bool $record_toasts = true;

    /**
     * Messages of flash() (record actions, saved exports …) as toasts instead
     * of the one-time banner (Includes/FlashMessage), for apps whose layouts
     * leave the banner out.
     */
    private static bool $flash_as_toast = false;

    /**
     * Title and actions ("New", "Export", "Edit", record actions) of the list,
     * detail and edit pages in the top bar (Includes/FrontdeskTopbar) instead
     * of the page's own head; for apps with the kit's app shell
     * (docs/app-shell.md).
     */
    private static bool $topbar = false;

    private static $allowed_actions = [
        'index',
        'EditForm',
        'view',
        'edit'   => '->canEdit',
        'add'    => '->canEdit',
        'save'         => '->canEdit',
        'savecontinue' => '->canEdit',
        'delete'       => '->canEdit',
        'export',
        'bulk'         => '->canEdit',
        'bulkdialog'   => '->canEdit',
        'recordaction',
        'saveview',
        'deleteview',
        'choosecolumns',
        'file',
        // Exports set up by members; the permission is checked in the actions
        'savedexports',
        'savedexport',
        'SavedExportForm',
        'savedexportdelete',
        'savedexportcopy',
    ];

    public function init()
    {
        parent::init();
        // "New report" (reports page): hint above the list until saved
        $this->noteNewReportRequest();

        $this->templates['index'] = [
            static::class,
            FrontdeskController::class,
            'Page',
        ];
        $this->templates['view'] = [
            static::class . '_view',
            FrontdeskController::class . '_view',
            FrontdeskController::class,
            'Page',
        ];
        $this->templates['edit'] = [
            static::class . '_edit',
            FrontdeskController::class . '_edit',
            FrontdeskController::class,
            'Page',
        ];
        // Dialogs shown as a page without htmx: the form layout, not the list.
        foreach (['bulkdialog', 'bulkedit'] as $action) {
            $this->templates[$action] = [
                static::class . '_edit',
                FrontdeskController::class . '_edit',
                'Page',
            ];
        }
        $this->templates['add'] = [
            static::class . '_add',
            static::class . '_edit',
            FrontdeskController::class . '_add',
            FrontdeskController::class . '_edit',
            FrontdeskController::class,
            'Page',
        ];
    }

    /**
     * Checks canView() before the action runs, not only afterwards in
     * handleRequest(): an action that sends its output itself (a PDF or file
     * stream) or changes data would otherwise run for anybody, and only its
     * response would be replaced. The 403 becomes the login redirect or the
     * access-denied page in handleRequest().
     */
    protected function handleAction($request, $action)
    {
        // canView() of an app's controller may look at getAction() (public actions).
        $this->action = $action;
        if (!$this->canView()) {
            return HTTPResponse::create('', 403);
        }
        return parent::handleAction($request, $action);
    }

    public function handleRequest(HTTPRequest $request): HTTPResponse
    {
        $response = parent::handleRequest($request);

        // A nested sub-controller may already have redirected to the login form.
        if (!$this->canView() && $response->isRedirect()) {
            return $response;
        }

        if (!$this->canView()) {
            return $this->accessDenied($request, _t(self::class . '.PERMISSION_FAILURE_LOGIN', 'Please log in to access this area.'));
        }

        if ($response->getStatusCode() == 403) {
            return $this->accessDenied($request, _t(self::class . '.PERMISSION_FAILURE_ACCESS', 'You do not have permission to perform this action.'));
        }

        return $response;
    }

    /**
     * Response for a request without access: the login form for guests, a 403
     * error page for logged-in members.
     *
     * Security::permissionFailure() answers logged-in members with the login
     * form as well. Login setups that redirect away from that form (a shared
     * login host, for example) then send the member back to the page they may
     * not see, which ends in a redirect loop and finally in the rate limit of
     * /Security (429).
     */
    protected function accessDenied(HTTPRequest $request, string $message): HTTPResponse
    {
        if (Security::getCurrentUser()) {
            $wantsPage = !$request->isAjax() && !$request->getHeader('HX-Request');
            $response = HTTPResponse::create(
                $wantsPage ? FrontdeskErrorExtension::render(403) : _t(FrontdeskErrorExtension::class . '.FORBIDDEN', 'No access'),
                403
            );
            $response->addHeader('Content-Type', $wantsPage ? 'text/html; charset=utf-8' : 'text/plain; charset=utf-8');
            return $response;
        }

        $this->pushCurrent();
        try {
            $response = Security::permissionFailure($this, $message);
            if (!$response->isRedirect()) {
                $response->addHeader('Content-Type', 'text/html');
            }
            return $response;
        } finally {
            $this->popCurrent();
        }
    }

    /**
     * Returns the ID of the record being edited/viewed/deleted, or null when
     * there is none (e.g. on add/index). Sub-controllers override this to
     * guard against the parent's URL match leaking its own ID into params.
     */
    protected function currentRecordID(): ?int
    {
        // A submitted edit form posts to <segment>/EditForm without an ID in the URL.
        // The form must be built for the submitted record, so that field levels that
        // depend on the record (e.g. its status) match the form that was shown;
        // findRecord() still checks the record against the base list.
        $request = $this->getRequest();
        if ($this->getAction() === 'EditForm' && $request->isPOST()) {
            $id = (int) $request->postVar('ID');
            return $id ?: null;
        }
        if (!in_array($this->getAction(), ['edit', 'view', 'delete'], true)) {
            return null;
        }
        $id = $this->getRequest()->param('ID');
        return $id ? (int) $id : null;
    }

    // ─── Override in subclass ─────────────────────────────────────────────────

    protected function defineColumns(): ColumnCollection
    {
        $collection = ColumnCollection::fromSummaryFields($this->getManagedModel());
        // Auto-link the first column to the view action
        if ($collection->count() > 0) {
            $collection->first()->link('view/{ID}');
        }
        return $collection;
    }

    protected function defineFilters(): FilterCollection
    {
        return FilterCollection::create();
    }

    /**
     * Actions for records selected via the checkbox column. Without bulk
     * actions the list has no checkbox column.
     *
     * @return BulkAction[]
     */
    protected function defineBulkActions(): array
    {
        return [];
    }

    /**
     * @param DataObject $record
     * @return RowAction[]
     */
    protected function defineRowActions(DataObject $record): array
    {
        $actions = [];
        $actions[] = RowAction::link(_t(self::class . '.ACTION_VIEW', 'View'), $this->Link('view/' . $record->ID));
        if ($this->canEdit()) {
            $actions[] = RowAction::edit($this->Link('edit/' . $record->ID));
            $actions[] = RowAction::delete($this->Link('delete/' . $record->ID));
        }
        return $actions;
    }

    /**
     * Return an ArrayList of field name/value pairs for the detail view.
     * Override to customise which fields are shown and in what order.
     */
    protected function defineViewFields(DataObject $record): ArrayList
    {
        return ArrayList::create(array_values($this->viewFieldRows($record)));
    }

    /**
     * View rows keyed by form field name (has_one relations as "<Name>ID"),
     * see defineViewFields(). Used to arrange rows by a FieldLayout.
     *
     * @return array<string, ArrayData>
     */
    protected function viewFieldRows(DataObject $record): array
    {
        $rows = [];

        // DB fields (respects field_labels)
        $labels = $record->fieldLabels(false);
        $hidden = $this->hiddenFields($record);
        foreach ($record->config()->get('db') ?? [] as $name => $type) {
            if (in_array($name, $hidden, true)) {
                continue;
            }
            $rows[$name] = ViewRow::forField($labels[$name] ?? $name, $record, $name);
        }

        // has_one relations
        foreach ($record->config()->get('has_one') ?? [] as $name => $class) {
            if (in_array($name, $hidden, true)) {
                continue;
            }
            $label = $labels[$name] ?? $name;
            if (is_string($class) && is_a($class, File::class, true)) {
                // Files (images with a preview), linked to the protected download
                $file = RecordFiles::fileOf($record, $name);
                if ($file) {
                    $rows[$name . 'ID'] = RecordFiles::viewRow($label, $file, $this->fileLink($record, $name . 'ID'));
                }
                continue;
            }
            $related = $record->$name();
            if (!$related || !$related->exists()) {
                continue;
            }
            $rows[$name . 'ID'] = ArrayData::create([
                'Label' => $label,
                'Value' => (string) $related->getTitle(),
                'Type'  => 'text',
            ]);
        }

        // many_many catalog fields: titles of the entries
        $catalogs = Catalogs::singleton();
        foreach ($catalogs->fieldsOf($record) as $relation => $key) {
            if ($catalogs->relationType($record::class, $relation) === 'many_many') {
                $rows[$relation] = ArrayData::create([
                    'Label' => $labels[$relation] ?? $catalogs->title($key),
                    'Value' => $catalogs->titlesOf($record, $relation),
                    'Type'  => 'text',
                ]);
            }
        }

        // has_many relations: show the count, unless a sub-controller lists them
        $listed = [];
        foreach (static::config()->get('sub_controllers') ?? [] as $subClass) {
            $listed[] = singleton($subClass)->config()->get('managed_model');
        }
        foreach (array_keys($record->config()->get('has_many') ?? []) as $name) {
            if (in_array(DataObject::getSchema()->hasManyComponent($record::class, $name), $listed, true)) {
                continue;
            }
            $rows[$name] = ArrayData::create([
                'Label' => $labels[$name] ?? $name,
                'Value' => (string) $record->$name()->count(),
                'Type'  => 'text',
            ]);
        }

        return $rows;
    }

    protected function defineViewActions(DataObject $record): ArrayList
    {
        $actions = ArrayList::create();
        $currentAction = $this->getAction();
        if ($this->canEdit()) {
            $actions->push(ArrayData::create([
                'Title'   => _t(self::class . '.ACTION_EDIT', 'Edit'),
                'Link'    => $this->Link('edit/' . $record->ID),
                'Primary' => true,
                'Active'  => $currentAction === 'edit',
            ]));
        }
        $actions->push(ArrayData::create([
            'Title'   => _t(self::class . '.ACTION_BACK', '← Back'),
            'Link'    => $this->Link(),
            'Primary' => false,
            'Active'  => false,
        ]));
        return $actions;
    }

    /**
     * Actions on a single record, shown on the record view (see RecordAction).
     * Return only the actions the current user may run on this record: the
     * controller executes nothing else. Runs for users who can view the list.
     *
     * @return RecordAction[]
     */
    protected function defineRecordActions(DataObject $record): array
    {
        return [];
    }

    /**
     * Timeline of the record (TimelineEntry rows), shown below the record view.
     * Null = no timeline.
     */
    protected function defineTimeline(DataObject $record): ?ArrayList
    {
        return null;
    }

    protected function timelineTitle(): string
    {
        return _t(self::class . '.TIMELINE', 'Timeline');
    }

    protected function defineViewContent(DataObject $record): DBHTMLText
    {
        $layout = $this->defineFieldLayout($record);
        if ($layout) {
            return $this->renderWith(
                'Atwx\\SilverstripeFrontdeskKit\\Includes\\ViewGroups',
                ['ViewGroups' => $layout->viewGroups($this->viewFieldRows($record))]
            );
        }
        return $this->renderWith(
            'Atwx\\SilverstripeFrontdeskKit\\Includes\\ViewDetail',
            ['ViewFields' => $this->defineViewFields($record)]
        );
    }

    /**
     * Fields left out of the form and the record view: the model's config
     * `fdk_hidden_fields` (e.g. [LegacyID]). Names of db fields and has_one
     * relations, given with or without "ID"; the result holds both spellings.
     *
     * @return array<int, string>
     */
    protected function hiddenFields(DataObject $record): array
    {
        return RecordFieldNames::withRelationNames((array) $record->config()->get('fdk_hidden_fields'));
    }

    protected function formFields(FieldList $fields): FieldList
    {
        return $fields;
    }

    /**
     * Groups and access levels of the record's fields, used by the edit form,
     * the record view and saving (changes to fields that are not writable are
     * reset). $record is null when a new record is added. Null = no layout.
     */
    protected function defineFieldLayout(?DataObject $record): ?FieldLayout
    {
        return null;
    }

    // ─── CRUD Actions ─────────────────────────────────────────────────────────

    public function index(HTTPRequest $request)
    {
        if ($this->isHtmxRequest()) {
            return $this->renderPartial(
                'Atwx\\SilverstripeFrontdeskKit\\Includes\\ListTable',
                ['Items' => $this->getItems(), 'Columns' => $this->Columns()]
            );
        }

        return [];
    }

    public function view(HTTPRequest $request)
    {
        $id = $request->param('ID');
        $class = $this->getManagedModel();
        if (!$id) {
            return $this->httpError(404);
        }
        $item = $this->findRecord((int) $id, 'canView');
        if (!$item) {
            return $this->httpError(404);
        }
        $this->noteRecentView($item);
        $title = $item->hasMethod('Title') ? $item->Title() : ($item->getTitle() ?: $item->singular_name() . ' #' . $item->ID);
        $pages = $this->defineRecordPages($item);
        $segment = (string) $request->param('OtherID');
        if ($this->timelinePageEnabled() && $segment === $this->timelinePageSegment() && !$pages?->find($segment)) {
            return $this->historyView($item, $title);
        }
        if ($pages) {
            return $this->recordPageView($item, $pages, $segment, $title);
        }
        $viewActions = $this->defineViewActions($item);
        $recordActions = $this->recordActionsFor($item);
        return [
            'Item'              => $item,
            'Title'             => $title,
            'ViewFields'        => $this->defineViewFields($item),
            'ViewActions'       => $this->buttonViewActions($viewActions),
            'ViewContent'       => $this->defineViewContent($item),
            'RecordActions'     => $recordActions,
            'MoreMenu'          => $this->recordMoreMenu($item, $viewActions, $recordActions),
            'Timeline'          => $this->timelinePageEnabled() ? null : $this->timelineFor($item),
            'TimelineTitle'     => $this->timelineTitle(),
            'SubControllerData' => $this->getSubControllerData($item),
        ];
    }

    /**
     * Notes the view of the record and of its related records
     * (recentViewRecords()) for the current member, if `recent_views` is on.
     */
    protected function noteRecentView(DataObject $record): void
    {
        if (!static::config()->get('recent_views') || $this->isHtmxRequest()) {
            return;
        }
        RecentView::note($record, static::class);
        $related = $this->recentViewRecords($record);
        $this->extend('updateRecentViewRecords', $related, $record);
        foreach ($related as $other) {
            if (!$other instanceof DataObject || !$other->exists()) {
                continue;
            }
            $controller = RecentView::controllerFor($other::class);
            if ($controller ? singleton($controller)->canViewRecord($other) : $other->canView()) {
                RecentView::note($other, (string) $controller);
            }
        }
    }

    /**
     * Records noted as viewed together with the record, e.g. the family of a
     * student. They are listed under their own controller.
     *
     * @return array<int, DataObject>
     */
    protected function recentViewRecords(DataObject $record): array
    {
        return [];
    }

    protected function getSubControllerData(DataObject $record): ArrayList
    {
        $result = ArrayList::create();
        if (static::config()->get('sub_controller_tabs')) {
            return $result;
        }
        foreach (static::config()->get('sub_controllers') ?? [] as $class) {
            $segment = singleton($class)->config()->get('url_segment');
            $title   = singleton($class)->config()->get('title');
            $result->push(ArrayData::create([
                'Title'   => $title,
                'Segment' => $segment,
                'Url'     => $this->Link($segment . '/' . $record->ID),
            ]));
        }
        return $result;
    }

    /**
     * Tabs of a record (record view plus one tab per sub-controller) when
     * sub_controller_tabs is enabled, null otherwise.
     *
     * @param string|null $active url_segment of the active sub-controller, null for the record view
     */
    public function RecordTabs(int $recordID, ?string $active = null): ?ArrayList
    {
        if (!static::config()->get('sub_controller_tabs') || !$recordID) {
            return null;
        }
        $tabs = ArrayList::create([ArrayData::create([
            'Title'  => $this->overviewTabTitle(),
            'Link'   => $this->Link('view/' . $recordID),
            'Active' => $active === null,
        ])]);
        foreach (static::config()->get('sub_controllers') ?? [] as $class) {
            $segment = singleton($class)->config()->get('url_segment');
            $tabs->push(ArrayData::create([
                'Title'  => singleton($class)->config()->get('title'),
                'Link'   => $this->Link($segment . '/' . $recordID),
                'Active' => $active === $segment,
            ]));
        }
        return $tabs;
    }

    /**
     * Label of the first tab (the record view).
     */
    protected function overviewTabTitle(): string
    {
        return _t(self::class . '.TAB_OVERVIEW', 'Overview');
    }

    /**
     * Tabs shown above the current page, see RecordTabs().
     */
    public function Tabs(): ?ArrayList
    {
        if ($this->getAction() !== 'view') {
            return null;
        }
        return $this->RecordTabs((int) $this->getRequest()->param('ID'));
    }

    public function edit(HTTPRequest $request)
    {
        $form = $this->EditForm();
        $id = $request->param('ID');
        $class = $this->getManagedModel();
        $item = null;
        if ($id) {
            $item = $this->findRecord((int) $id, 'canEdit');
            if (!$item) {
                return $this->httpError(404);
            }
            // After a failed save the submitted values were restored from the session; keep them.
            if ($form->getSessionData() === null) {
                $form->loadDataFrom($item);
            }
        }
        if ($form->getSessionData() === null) {
            $form->loadDataFrom(['BackURL' => $request->getVar('BackURL') ?: $this->resolveBackURL($request)]);
        }
        $title = _t(self::class . '.TITLE_EDIT', 'Edit {name}', ['name' => singleton($class)->i18n_singular_name()]);

        if ($this->isHtmxRequest()) {
            return $this->renderPartial(
                'Atwx\\SilverstripeFrontdeskKit\\Includes\\EditFormModal',
                ['Form' => $form, 'Title' => $title, 'Item' => $item]
            );
        }

        return [
            'Form' => $form,
            'Item' => $item,
            'Title' => $title,
            'Actions' => false,
        ];
    }

    public function add(HTTPRequest $request)
    {
        $this->assertCanCreate();
        $form = $this->EditForm();
        if ($form->getSessionData() === null) {
            // Defaults of the model (e.g. a checkbox that is on for new records)
            $class = $this->getManagedModel();
            $form->loadDataFrom($class::create(), Form::MERGE_IGNORE_FALSEISH);
            $form->loadDataFrom($request->getVars());
            $form->loadDataFrom(['BackURL' => $request->getVar('BackURL') ?: $this->resolveBackURL($request)]);
        }
        $class = $this->getManagedModel();
        $title = _t(self::class . '.TITLE_NEW', 'New {name}', ['name' => singleton($class)->i18n_singular_name()]);

        if ($this->isHtmxRequest()) {
            return $this->renderPartial(
                'Atwx\\SilverstripeFrontdeskKit\\Includes\\EditFormModal',
                ['Form' => $form, 'Title' => $title, 'Item' => null]
            );
        }

        return [
            'Title' => $title,
            'Form' => $form,
            'Actions' => false,
        ];
    }

    public function save($data, Form $form)
    {
        $class = $this->getManagedModel();

        $isNew = empty($data['ID']);
        if (!$isNew) {
            $item = $this->findRecord((int) $data['ID'], 'canEdit');
            if (!$item) {
                return $this->httpError(404);
            }
        } else {
            $this->assertCanCreate();
            $item = $class::create();
        }

        $form->saveInto($item);
        $this->formLayout($isNew ? null : $item)?->resetLockedChanges($item);
        $this->beforeWrite($item, $data);
        $item->write();
        $this->afterWrite($item, $data);
        $this->recordToast($item, $isNew ? 'created' : 'saved');

        if ($isNew) {
            return $this->redirect($this->Link('view/' . $item->ID));
        }

        $backURL = $data['BackURL'] ?? $this->Link();
        return $this->redirect($backURL ?: $this->Link());
    }

    public function savecontinue($data, Form $form)
    {
        $class = $this->getManagedModel();

        if (!empty($data['ID'])) {
            $item = $this->findRecord((int) $data['ID'], 'canEdit');
            if (!$item) {
                return $this->httpError(404);
            }
        } else {
            $this->assertCanCreate();
            $item = $class::create();
        }

        $isNew = !$item->isInDB();
        $form->saveInto($item);
        $this->formLayout($isNew ? null : $item)?->resetLockedChanges($item);
        $this->beforeWrite($item, $data);
        $item->write();
        $this->afterWrite($item, $data);
        $this->recordToast($item, $isNew ? 'created' : 'saved');

        return $this->redirect($this->Link('edit/' . $item->ID));
    }

    public function delete(HTTPRequest $request)
    {
        $this->assertDeleteMethod($request);
        $id = $request->param('ID');
        if ($id) {
            $item = $this->findRecord((int) $id, 'canDelete');
            if ($item) {
                $this->beforeDelete($item);
                $deleted = clone $item;
                $item->delete();
                RecentView::forget($item);
                $this->afterDelete($item);
                $this->recordToast($deleted, 'deleted');
            }
        }

        if ($this->isHtmxRequest()) {
            // Return empty 200 — HTMX will remove the target element
            return HTTPResponse::create('', 200);
        }

        return $this->redirectBack();
    }

    /**
     * Applies a bulk action to the selected records (POST with CSRF token).
     * The records are the checked ones (ids[]) or, with all=1, all records of
     * the list as filtered by the query string of the request; with
     * check_record_permissions only records the user may edit are passed to
     * the handler. Actions with fields() run through bulkdialog instead.
     */
    public function bulk(HTTPRequest $request)
    {
        if (!$request->isPOST() || !SecurityToken::inst()->checkRequest($request)) {
            return $this->httpError(400);
        }
        [$action, $option] = $this->requestedBulkAction($request);
        if (!$action || $action->hasFields()) {
            return $this->httpError(400);
        }
        $backURL = $this->bulkBackURL($request);
        $records = $this->bulkRecords($request);
        if (!$records->exists()) {
            // Nothing chosen (e.g. the list was reloaded meanwhile): do not run the action.
            $this->setBulkMessage(_t(self::class . '.BULK_NONE_SELECTED', 'No records selected.'));
            return $this->redirect($backURL);
        }
        return $this->bulkResult($action->handle($records, $option), $backURL, false);
    }

    /**
     * Dialog of a bulk action with fields() (in the modal): POST from the bulk
     * bar opens it for the chosen records, POST with BulkSubmit validates the
     * fields and runs the action (htmx: redirect via HX-Redirect).
     */
    public function bulkdialog(HTTPRequest $request)
    {
        if (!$request->isPOST() || !SecurityToken::inst()->checkRequest($request)) {
            return $this->httpError(400);
        }
        [$action] = $this->requestedBulkAction($request);
        if (!$action || !$action->hasFields()) {
            return $this->httpError(400);
        }
        $records = $this->bulkRecords($request);
        $count = $records->count();
        $form = $this->bulkActionForm($action, $request, $count);
        $htmx = $this->isHtmxRequest();
        if ($request->postVar('BulkSubmit') && $count > 0) {
            $form->loadDataFrom($request->postVars());
            if ($form->validate()->isValid()) {
                $data = [];
                foreach ($action->getFields()->dataFields() as $name => $field) {
                    $data[$name] = $form->Fields()->dataFieldByName($name)?->dataValue();
                }
                return $this->bulkResult($action->handle($records, $data), $this->bulkBackURL($request), $htmx);
            }
        }
        $title = $action->getLabel();
        if ($htmx) {
            return $this->renderPartial(
                'Atwx\\SilverstripeFrontdeskKit\\Includes\\EditFormModal',
                ['Form' => $form, 'Title' => $title, 'Item' => null]
            );
        }
        return ['Title' => $title, 'Form' => $form, 'Actions' => false];
    }

    /**
     * The bulk action named in BulkAction ("<name>" or "<name>:<option>") and
     * the option; [null, null] for an unknown action or option.
     *
     * @return array{0: ?BulkAction, 1: ?string}
     */
    protected function requestedBulkAction(HTTPRequest $request): array
    {
        [$name, $option] = array_pad(explode(':', (string) $request->requestVar('BulkAction'), 2), 2, null);
        foreach ($this->defineBulkActions() as $candidate) {
            if ($candidate->getName() !== $name) {
                continue;
            }
            if ($candidate->getOptions() && !array_key_exists((string) $option, $candidate->getOptions())) {
                return [null, null];
            }
            return [$candidate, $option];
        }
        return [null, null];
    }

    /**
     * Records a bulk action applies to: the checked ones (ids[]) or, with
     * all=1, all records of the list filtered like the list (the request's
     * query string carries the list's filters and view); always within the
     * base list, with check_record_permissions only editable ones.
     *
     * @return DataList<DataObject>
     */
    protected function bulkRecords(HTTPRequest $request): DataList
    {
        if ($request->requestVar('all')) {
            $records = $this->getQuery();
        } else {
            $ids = array_filter(array_map('intval', (array) $request->requestVar('ids')));
            $records = $this->getBaseList()->filter('ID', $ids ?: [0]);
        }
        if (static::config()->get('check_record_permissions')) {
            $allowed = [];
            foreach ($records as $record) {
                if ($record->canEdit()) {
                    $allowed[] = $record->ID;
                }
            }
            $records = $records->filter('ID', $allowed ?: [0]);
        }
        return $records;
    }

    protected function bulkBackURL(HTTPRequest $request): string
    {
        $back = (string) $request->requestVar('BackURL');
        return Director::is_site_url($back) ? $back : $this->Link();
    }

    protected function setBulkMessage(string $message): void
    {
        $this->getRequest()->getSession()->set('FrontdeskBulkMessage', $message);
    }

    /**
     * Response after a bulk action: the handler's response, or back to the
     * list with its message (for htmx via HX-Redirect).
     */
    protected function bulkResult(HTTPResponse|string|null $result, string $backURL, bool $htmx): HTTPResponse
    {
        if ($result instanceof HTTPResponse) {
            return $result;
        }
        if (is_string($result) && $result !== '') {
            $this->setBulkMessage($result);
        }
        if ($htmx) {
            return HTTPResponse::create('', 200)->addHeader('HX-Redirect', $backURL);
        }
        return $this->redirect($backURL);
    }

    /**
     * Form of a bulk action with fields(): its fields, the selection (hidden),
     * a hint "for N entries" and required fields; posts to bulkdialog with the
     * list's query string, via htmx into the modal (not for newWindow()).
     */
    protected function bulkActionForm(BulkAction $action, HTTPRequest $request, int $count): Form
    {
        $fields = $action->getFields();
        $fields->unshift(LiteralField::create('BulkCount', '<p class="fdk-bulk-dialog-count text-sm opacity-70 mb-2">'
            . htmlspecialchars($count > 0
                ? _t(self::class . '.BULK_FOR_COUNT', 'For {count} entries', ['count' => $count])
                : _t(self::class . '.BULK_NONE_SELECTED', 'No records selected.'))
            . '</p>'));
        $fields->push(HiddenField::create('BulkAction', 'BulkAction', $action->getName()));
        $fields->push(HiddenField::create('BulkSubmit', 'BulkSubmit', '1'));
        $fields->push(HiddenField::create('BackURL', 'BackURL', $this->bulkBackURL($request)));
        $fields->push(HiddenField::create('all', 'all', $request->requestVar('all') ? '1' : ''));
        $ids = array_filter(array_map('intval', (array) $request->requestVar('ids')));
        $fields->push(LiteralField::create('BulkIds', implode('', array_map(
            fn (int $id) => '<input type="hidden" name="ids[]" value="' . $id . '">',
            $ids
        ))));
        $actions = FieldList::create(
            LiteralField::create('Cancel', '<a href="javascript:void(0);" onclick="var d=this.closest(\'dialog\'); '
                . 'if(d){d.close();return false;} history.back();" class="btn">'
                . _t(self::class . '.ACTION_CANCEL', 'Cancel') . '</a>')
        );
        if ($count > 0) {
            $actions->unshift(FormAction::create('doBulk', $action->getSubmitLabel())->addExtraClass('btn-primary'));
        }
        $form = Form::create($this, 'BulkActionForm', $fields, $actions);
        if ($action->getRequiredFields()) {
            $form->setValidator(RequiredFieldsValidator::create($action->getRequiredFields()));
        }
        $query = http_build_query($request->getVars());
        $form->setFormAction($this->Link('bulkdialog') . ($query !== '' ? '?' . $query : ''));
        if ($action->opensNewWindow()) {
            $form->setAttribute('target', '_blank');
        } else {
            $form->setAttribute('hx-post', $form->FormAction());
            $form->setAttribute('hx-target', '#fdk-modal-content');
        }
        return $form;
    }

    /**
     * Runs a record action (POST with CSRF token) and returns to the record view.
     */
    public function recordaction(HTTPRequest $request)
    {
        $record = $this->findRecord((int) $request->param('ID'), 'canView');
        if (!$record) {
            return $this->httpError(404);
        }
        return $this->runRecordAction($request, $record, $this->Link('view/' . $record->ID));
    }

    protected function recordActionUrl(DataObject $record): string
    {
        return $this->Link('recordaction/' . $record->ID);
    }

    protected function timelineFor(DataObject $record): ?ArrayList
    {
        $timeline = $this->defineTimeline($record);
        if ($timeline === null) {
            return null;
        }
        $entries = $timeline->toArray();
        usort($entries, fn ($a, $b) => (int) $b->Timestamp <=> (int) $a->Timestamp);
        return ArrayList::create($entries);
    }

    /**
     * Bulk actions of the list; none for members who may not edit (the bulk
     * action itself requires canEdit()), so they get no checkboxes either.
     */
    public function BulkActions(): ArrayList
    {
        return ArrayList::create($this->canEdit() ? $this->defineBulkActions() : []);
    }

    /**
     * Message of the last bulk action (shown once).
     */
    public function BulkMessage(): ?string
    {
        if ($this->bulkMessage === false) {
            $session = $this->getRequest()->getSession();
            $this->bulkMessage = $session->get('FrontdeskBulkMessage');
            $session->clear('FrontdeskBulkMessage');
        }
        return $this->bulkMessage;
    }

    /** Message of the last bulk action, read once per request (false = not read yet). */
    private string|null|false $bulkMessage = false;

    public function export(HTTPRequest $request)
    {
        $saved = (int) $request->getVar('saved');
        $data = $saved ? $this->savedExportData($saved) : $this->exportData((string) $request->getVar('export'));
        if (!$data) {
            return $this->httpError(404);
        }
        $this->writeXlsx($data['items'], $data['columns'], $data['fileName']);
        return null;
    }

    /**
     * Records, columns and file name of the default export ($key = '') or of
     * an additional export (defineExports()); null if that export is not
     * offered in the current view.
     *
     * @return array{items: DataList<DataObject>, columns: ColumnCollection, fileName: string}|null
     */
    protected function exportData(string $key): ?array
    {
        $items = $this->getQuery();
        if ($key !== '') {
            $export = $this->currentExport($key);
            if (!$export) {
                return null;
            }
            $spec = $export->getColumns();
            if (is_callable($spec)) {
                $columns = $spec();
            } elseif (is_array($spec)) {
                $columns = $this->selectColumns($this->defineColumns(), $spec);
            } else {
                $columns = $this->defineColumns()->withoutOptional();
            }
            return [
                'items' => $export->applyTo($items),
                'columns' => $columns->forExport(),
                'fileName' => $export->getFileName(),
            ];
        }
        $names = $this->currentListView()?->getExportColumns();
        $columns = $names ? $this->selectColumns($this->defineColumns(), $names) : $this->defineColumns()->withoutOptional();
        $plural = strtolower(DataObject::singleton($this->getManagedModel())->i18n_plural_name());
        return [
            'items' => $items,
            'columns' => $columns->forExport(),
            'fileName' => 'export-' . $plural . '-' . date('Y-m-d') . '.xlsx',
        ];
    }

    /**
     * Additional exports of the list, each with its own button, file name and
     * columns (see Export and docs/columns.md).
     *
     * @return array<int, Export>
     */
    protected function defineExports(): array
    {
        return [];
    }

    /**
     * The additional export with the key, if it is offered in the current view.
     */
    protected function currentExport(string $key): ?Export
    {
        foreach ($this->defineExports() as $export) {
            if ($export->getKey() === $key && $this->isOfferedInCurrentView($export)) {
                return $export;
            }
        }
        return null;
    }

    /**
     * Writes the records with the columns as xlsx download: large exports as a
     * stream (export_stream_rows), the others with PhpSpreadsheet
     * (buildSpreadsheet(), hook updateSpreadsheet).
     */
    protected function writeXlsx(iterable $items, ColumnCollection $columns, string $fileName): void
    {
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . rawurlencode($fileName) . '"');
        if ($this->streamsExport($items)) {
            XlsxStream::write($this->exportRows($items), $columns, 'php://output');
            return;
        }
        $writer = new Xlsx($this->buildSpreadsheet($items, $columns));
        $writer->save('php://output');
    }

    /**
     * Whether the export is written as a stream: from export_stream_rows rows, and
     * always for lists that cannot be counted (e.g. a generator).
     */
    protected function streamsExport(iterable $items): bool
    {
        $limit = (int) static::config()->get('export_stream_rows');
        if ($limit <= 0) {
            return false;
        }
        return !$items instanceof \Countable || count($items) >= $limit;
    }

    /**
     * The records of an export one by one: a DataList in chunks of
     * export_chunk_size, so that only one chunk is in memory. Override to load
     * relations of a chunk at once (e.g. DataList::eagerLoad()).
     *
     * @param iterable<DataObject> $items
     * @return iterable<DataObject>
     */
    protected function exportRows(iterable $items): iterable
    {
        if (!$items instanceof DataList) {
            yield from $items;
            return;
        }
        $size = max(1, (int) static::config()->get('export_chunk_size'));
        for ($offset = 0;; $offset += $size) {
            $chunk = $this->exportChunk($items->limit($size, $offset));
            yield from $chunk;
            if (count($chunk) < $size) {
                return;
            }
        }
    }

    /**
     * One chunk of an export as records: the place to load relations of the
     * chunk at once.
     *
     * @param DataList<DataObject> $chunk
     * @return array<int, DataObject>
     */
    protected function exportChunk(DataList $chunk): array
    {
        return $chunk->toArray();
    }

    /**
     * The export sheet: a bold, frozen header row with an autofilter, column
     * widths from Column::width() (otherwise fitted to the content), values as
     * text. Hook updateSpreadsheet(Spreadsheet, ColumnCollection).
     *
     * @param iterable<DataObject> $items
     */
    protected function buildSpreadsheet(iterable $items, ColumnCollection $columns): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $index = 1;
        foreach ($columns as $column) {
            $sheet->setCellValue([$index, 1], $column->getLabel());
            $dimension = $sheet->getColumnDimensionByColumn($index);
            if ($column->getWidth() !== null) {
                $dimension->setWidth($column->getWidth());
            } else {
                $dimension->setAutoSize(true);
            }
            $index++;
        }
        $row = 2;
        foreach ($this->exportRows($items) as $item) {
            $index = 1;
            foreach ($columns as $column) {
                $sheet->setCellValue([$index, $row], $column->exportValue($item));
                $index++;
            }
            $row++;
        }
        $last = $sheet->getHighestColumn();
        if ($index > 1) {
            $sheet->getStyle('A1:' . $last . '1')->getFont()->setBold(true);
            $sheet->freezePane('A2');
            $sheet->setAutoFilter('A1:' . $last . max(1, $row - 1));
        }
        $this->extend('updateSpreadsheet', $spreadsheet, $columns);
        return $spreadsheet;
    }

    // ─── Form ─────────────────────────────────────────────────────────────────

    public function EditForm(): Form
    {
        $class = $this->getManagedModel();
        $id = $this->currentRecordID();

        if ($id) {
            $item = $this->findRecord($id, 'canEdit');
        } else {
            $item = DataObject::singleton($class);
        }

        if (!$item) {
            $item = DataObject::singleton($class);
        }

        $scaffolded = CatalogFields::apply(FileUploadField::replaceCmsFields(
            SearchableDropdownField::replaceCmsFields(
                $item->scaffoldFormFields(['ignoreFields' => $this->hiddenFields($item)])
            ),
            $item
        ), $item);
        $fields = $this->formFields($scaffolded);
        $layout = $this->formLayout($item->isInDB() ? $item : null);
        if ($layout) {
            $fields = $layout->applyTo($fields);
        }
        $page = $item->isInDB() ? $this->requestedRecordPage($item) : null;
        if ($page) {
            $fields->push(HiddenField::create('RecordPage', 'RecordPage', $page->getSegment()));
        }
        $fields->push(HiddenField::create('ID', 'ID'));
        $fields->push(HiddenField::create('BackURL', 'BackURL'));

        $form = Form::create($this, 'EditForm', $fields, FieldList::create(
            FormAction::create('save', _t(self::class . '.ACTION_SAVE', 'Save')),
            FormAction::create('savecontinue', _t(self::class . '.ACTION_SAVE_CONTINUE', 'Save & Continue'))->addExtraClass('btn-ghost'),
            LiteralField::create('Cancel', '<a href="javascript:void(0);" onclick="var d=this.closest(\'dialog\'); if(d){d.close();return false;} history.back();" class="btn">' . _t(self::class . '.ACTION_CANCEL', 'Cancel') . '</a>')
        ));
        $form->setValidationResponseCallback(fn (ValidationResult $result) => $this->validationErrorResponse($form, $result));
        $this->extend('updateEditForm', $form, $item);
        if ($item->isInDB()) {
            $this->linkFileFields($form->Fields(), $item);
        }
        return $form;
    }

    /**
     * Sends the user back to the edit page after a failed save, with messages and submitted values.
     * The default redirectBack() would end on the list when the form was opened in a modal.
     */
    protected function validationErrorResponse(Form $form, ValidationResult $result): HTTPResponse
    {
        $data = $form->getData();
        $form->setSessionValidationResult($result);
        $form->setSessionData($data);
        $id = (int) ($data['ID'] ?? 0);
        $link = $this->Link($id ? 'edit/' . $id : 'add');
        if (!empty($data['BackURL']) && Director::is_site_url($data['BackURL'])) {
            $link .= '?BackURL=' . urlencode($data['BackURL']);
        }
        return $this->redirect($link);
    }

    // ─── Files ────────────────────────────────────────────────────────────────

    /**
     * Download of a file of a record: file/<ID>/<FieldName> (e.g. file/12/CertificateID).
     * The record must be in the list and viewable, the field a has_one File relation
     * visible in the record's field layout. ?download forces a download.
     */
    public function file(HTTPRequest $request)
    {
        if (!$this->canView()) {
            return $this->httpError(404);
        }
        $record = $this->findRecord((int) $request->param('ID'), 'canView');
        $file = $record
            ? RecordFiles::visibleFile($record, (string) $request->param('OtherID'), $this->defineFieldLayout($record))
            : null;
        if (!$file) {
            return $this->httpError(404);
        }
        return RecordFiles::response($file, $request->getVar('download') !== null);
    }

    public function fileLink(DataObject $record, string $fieldName): string
    {
        return $this->Link('file/' . $record->ID . '/' . $fieldName);
    }

    /**
     * Shows the current file (with download link) in the record's upload fields.
     */
    protected function linkFileFields(FieldList $fields, DataObject $record): void
    {
        foreach ($fields->dataFields() as $field) {
            if ($field instanceof FileUploadField) {
                $name = $field->getName();
                $field->setValue((int) $record->$name);
                $field->setDownloadLink($this->fileLink($record, $name));
            }
        }
    }

    // ─── Template data ────────────────────────────────────────────────────────

    public function Items(): PaginatedList
    {
        return $this->getItems();
    }

    /**
     * Columns of the list: those of the current view, else those chosen in the
     * "Spalten" menu, else the default ones (neither optional nor export-only).
     */
    public function Columns(): ColumnCollection
    {
        $names = $this->currentListView()?->getColumns() ?: $this->chosenColumnNames();
        $columns = $names ? $this->selectColumns($this->defineColumns(), $names) : $this->defineColumns()->forList();
        return $this->applyListViewGrouping($columns);
    }

    public function FilterForm(): ?Form
    {
        $filterCollection = $this->defineFilters();
        $fields = $filterCollection->toFieldList();
        if (!$this->FilterPanelEnabled()) {
            foreach (array_reverse($this->classicSearchFields()) as $field) {
                $fields->unshift($field);
            }
        }
        if($fields->count() === 0) {
            return null;
        }
        $actions = FieldList::create(
            FormAction::create('search', _t(self::class . '.ACTION_FILTER', 'Filter'))->addExtraClass('btn-ghost btn-sm')
        );
        $form = Form::create($this, 'FilterForm', $fields, $actions)
            ->setFormAction($this->Link())
            ->setFormMethod('GET');
        $request = $this->listRequest();
        $requestVars = $request->getVars();
        $view = $this->currentListView();
        if ($view) {
            $fields->push(HiddenField::create('view', 'view', $view->getKey()));
        } elseif ($this->defaultListViewKey() !== '') {
            $fields->push(HiddenField::create('view', 'view', 'all'));
        }
        if ($this->FilterPanelEnabled()) {
            // Submitting the panel means the filters were chosen (a view's presets are not merged again).
            $fields->push(HiddenField::create('filtered', 'filtered', '1'));
        }
        if ($filterCollection->hasAnyRequestParam($request)) {
            $form->loadDataFrom($requestVars);
        } else {
            $defaults = $filterCollection->getDefaults();
            $form->loadDataFrom($defaults);
        }
        foreach ($filterCollection->contextValues($requestVars) as $name => $value) {
            $fields->dataFieldByName($name)?->setValue($value);
        }
        // The search is no filter: its fields keep their value either way.
        foreach ([$this->searchParam(), $this->searchParam() . '_Scope'] as $name) {
            $fields->dataFieldByName($name)?->setValue($this->getRequest()->getVar($name));
        }
        return $form;
    }

    /**
     * Whether the page's title and actions go into the top bar (config topbar).
     */
    public function UsesTopbar(): bool
    {
        return (bool) static::config()->get('topbar');
    }

    /**
     * Which actions Includes/FrontdeskTopbar shows for this page: 'list' (New,
     * Export), 'view' (record actions, Edit, Back) or '' (none: forms and
     * pages that keep their own head, like record pages and history).
     */
    public function TopbarPageActions(): string
    {
        if (!$this->UsesTopbar()) {
            return '';
        }
        return match ((string) $this->getAction()) {
            '', 'index' => 'list',
            'view' => 'view',
            default => '',
        };
    }

    public function Title(): string
    {
        return (string) self::config()->get('title');
    }

    /**
     * Content below the list (override, e.g. a note or a second section).
     */
    public function ListFooter(): ?DBHTMLText
    {
        return null;
    }

    public function Actions(): ArrayList
    {
        $actions = ArrayList::create();
        if ($this->canAdd()) {
            $actions->push(ArrayData::create([
                'Title' => _t(self::class . '.ACTION_NEW', 'New'),
                'Primary' => true,
                'Link' => $this->Link('add') . '?BackURL=' . urlencode($this->Link()),
            ]));
        }
        $actions->push($this->exportAction());
        return $actions;
    }

    public function RowActionsFor(DataObject $record): ArrayData
    {
        $direct   = ArrayList::create();
        $dropdown = ArrayList::create();
        foreach ($this->defineRowActions($record) as $action) {
            $data = ArrayData::create([
                'Label'          => $action->getLabel(),
                'Url'            => $action->getUrl(),
                'IsDelete'       => $action->isDeleteAction(),
                'IsHtmx'         => $action->isHtmxAction(),
                'Method'         => $action->getMethod(),
                'HasConfirm'     => $action->getConfirmMessage() !== null,
                'ConfirmMessage' => (string) $action->getConfirmMessage(),
                'HasIcon'        => $action->getIcon() !== '',
                'Icon'           => $action->getIcon(),
                'Target'         => $action->getTarget(),
                'HasTarget'      => $action->getTarget() !== '',
                'RowId'          => $record->ID,
            ]);
            if ($action->isDirectAction()) {
                $direct->push($data);
            } else {
                $dropdown->push($data);
            }
        }
        return ArrayData::create([
            'DirectActions'      => $direct,
            'DropdownActions'    => $dropdown,
            'HasDropdownActions' => $dropdown->count() > 0,
        ]);
    }

    /**
     * Render a list of items with their columns and row actions as an ArrayList
     * suitable for the ListTable template.
     */
    public function ItemRows(): ArrayList
    {
        $rows = ArrayList::create();
        $columns = $this->Columns();
        $baseUrl = $this->Link();
        $group = null;
        $items = $this->getItems();
        $counts = $this->groupCounts($columns, $items->getList());
        $titleCounts = $counts === null ? $this->groupTitleCounts($columns, $items->getList()) : null;
        foreach ($items as $record) {
            $title = $columns->getGrouping() ? $columns->groupTitle($record) : null;
            $newGroup = $title !== null && $title !== $group;
            $count = null;
            if ($newGroup && $counts !== null) {
                $count = $counts[$this->groupKey($record->getField($columns->getGrouping()['field']))] ?? null;
            } elseif ($newGroup && $titleCounts !== null) {
                $count = $titleCounts[$title] ?? null;
            }
            $rows->push(ArrayData::create([
                'GroupTitle' => $newGroup ? $title : null,
                'GroupCount' => $count,
                'Record'     => $record,
                'Cells'      => $columns->renderFor($record, $baseUrl),
                'RowActions' => $this->RowActionsFor($record),
                'ID'         => $record->ID,
            ]));
            $group = $title;
        }
        return $rows;
    }

    /**
     * Records per value of the grouping field over the whole list (not only
     * the page), null when the list is not grouped by a database field.
     *
     * @return array<string, int>|null
     */
    protected function groupCounts(ColumnCollection $columns, \SilverStripe\Model\List\SS_List $list): ?array
    {
        $grouping = $columns->getGrouping();
        if (!$grouping || !$grouping['sort'] || !$list instanceof DataList
            || !DataObject::getSchema()->tableForField($list->dataClass(), $grouping['field'])) {
            return null;
        }
        $counts = [];
        foreach ($list->column($grouping['field']) as $value) {
            $key = $this->groupKey($value);
            $counts[$key] = ($counts[$key] ?? 0) + 1;
        }
        return $counts;
    }

    /**
     * Records per group title over the whole list, for groupings that are not
     * by a database field of the model (a relation like "Status.Title", a
     * value function). A has_one path counts by the relation's ID (the title
     * of a group taken from one of its records); otherwise
     * the records are read one by one, up to config group_count_limit (null
     * above it: no counts).
     *
     * @return array<string, int>|null
     */
    protected function groupTitleCounts(ColumnCollection $columns, \SilverStripe\Model\List\SS_List $list): ?array
    {
        $grouping = $columns->getGrouping();
        if (!$grouping || !$list instanceof DataList) {
            return null;
        }
        $field = $grouping['field'];
        $relation = str_contains($field, '.') ? strstr($field, '.', true) : null;
        $hasOne = $relation !== null
            && DataObject::getSchema()->hasOneComponent($list->dataClass(), $relation);
        $counts = [];
        if ($hasOne) {
            // One record per related object gives the title of its group
            $perID = array_count_values(array_map('intval', $list->column($relation . 'ID')));
            foreach ($perID as $id => $number) {
                $record = $list->filter($relation . 'ID', $id)->first();
                if ($record) {
                    $title = $columns->groupTitle($record);
                    $counts[$title] = ($counts[$title] ?? 0) + $number;
                }
            }
            return $counts;
        }
        $limit = (int) static::config()->get('group_count_limit');
        if ($list->count() > $limit) {
            return null;
        }
        foreach ($list as $record) {
            $title = $columns->groupTitle($record);
            $counts[$title] = ($counts[$title] ?? 0) + 1;
        }
        return $counts;
    }

    private function groupKey(mixed $value): string
    {
        return is_scalar($value) ? trim((string) $value) : '';
    }

    public function FilterIsActive(): bool
    {
        return $this->defineFilters()->isActive($this->listRequest());
    }

    /**
     * Override in subclasses to show aggregate stats above the list.
     * Each entry should expose Label, Value and optionally SubLabel.
     */
    public function SummaryStats(): ?ArrayList
    {
        return null;
    }

    public function CurrentQuery(): string
    {
        $vars = $this->getRequest()->getVars();
        unset($vars['SecurityID'], $vars['action_search']);
        return http_build_query($vars);
    }

    public function ContentLocale(): string
    {
        return i18n::convert_rfc1766(i18n::get_locale());
    }

    public function CurrentUser()
    {
        return Security::getCurrentUser();
    }

    /**
     * @return ArrayList<\SilverStripe\Model\ArrayData>
     */
    public function MainNavigation(): ArrayList
    {
        return FrontdeskNavigation::singleton()->main();
    }

    public function CurrentUserInitials(): string
    {
        $m = Security::getCurrentUser();
        if (!$m) {
            return '';
        }
        $init = strtoupper(mb_substr((string) $m->FirstName, 0, 1) . mb_substr((string) $m->Surname, 0, 1));
        return $init ?: strtoupper(mb_substr((string) $m->Email, 0, 1));
    }

    public function CurrentUserDisplayName(): string
    {
        $m = Security::getCurrentUser();
        if (!$m) {
            return '';
        }
        $name = trim(((string) $m->FirstName) . ' ' . ((string) $m->Surname));
        return $name !== '' ? $name : (string) $m->Email;
    }

    public function HasPermission(string $code): bool
    {
        $member = Security::getCurrentUser();
        if (!$member) {
            return false;
        }
        return Permission::checkMember($member, 'ADMIN') || Permission::checkMember($member, $code);
    }

    // ─── Permission ───────────────────────────────────────────────────────────

    public function canView($member = null): bool
    {
        $member = $member ?: Security::getCurrentUser();
        if (!$member) {
            return false;
        }
        if (Permission::checkMember($member, 'ADMIN')) {
            return true;
        }
        return Permission::checkMember($member, $this->getPermissionCode('VIEW'))
            || Permission::checkMember($member, $this->getPermissionCode('EDIT'));
    }

    public function canEdit($member = null): bool
    {
        $member = $member ?: Security::getCurrentUser();
        if (!$member) {
            return false;
        }
        if (Permission::checkMember($member, 'ADMIN')) {
            return true;
        }
        return Permission::checkMember($member, $this->getPermissionCode('EDIT'));
    }

    /**
     * Returns the permission code for this controller's action (VIEW or EDIT),
     * derived from $url_segment. Subclasses can override $permission_code to
     * pin a specific prefix.
     */
    public function getPermissionCode(string $action): string
    {
        $prefix = (string) $this->config()->get('permission_code');
        if (!$prefix) {
            $segment = (string) $this->config()->get('url_segment');
            $prefix = 'FDK_' . strtoupper(preg_replace('/[^A-Za-z0-9]+/', '_', $segment));
        }
        return $prefix . '_' . strtoupper($action);
    }

    public function providePermissions(): array
    {
        $perms = [];
        foreach (ClassInfo::subclassesFor(FrontdeskController::class) as $class) {
            if ($class === FrontdeskController::class || $class === FrontdeskSubController::class) {
                continue;
            }
            // Skip SubControllers — they inherit from their parent.
            if (is_subclass_of($class, FrontdeskSubController::class)) {
                continue;
            }
            $ref = new \ReflectionClass($class);
            if ($ref->isAbstract()) {
                continue;
            }
            $segment = (string) singleton($class)->config()->get('url_segment');
            if (!$segment) {
                continue;
            }
            $title = (string) singleton($class)->config()->get('title') ?: $segment;
            $prefix = (string) singleton($class)->config()->get('permission_code')
                ?: 'FDK_' . strtoupper(preg_replace('/[^A-Za-z0-9]+/', '_', $segment));
            $category = _t(self::class . '.PERMISSION_CATEGORY', 'Frontdesk Access');
            $perms[$prefix . '_VIEW'] = [
                'name' => _t(self::class . '.PERMISSION_VIEW', "View '{name}'", ['name' => $title]),
                'category' => $category,
            ];
            $perms[$prefix . '_EDIT'] = [
                'name' => _t(self::class . '.PERMISSION_EDIT', "Edit '{name}' (includes add/delete)", ['name' => $title]),
                'category' => $category,
            ];
            $perms[$prefix . '_EXPORT'] = [
                'name' => _t(self::class . '.PERMISSION_EXPORT', "Set up and share exports of '{name}'", ['name' => $title]),
                'category' => $category,
            ];
        }
        return $perms;
    }

    // ─── Routing ──────────────────────────────────────────────────────────────

    public function Link($action = null): string
    {
        $url = self::config()->get('url_segment');
        return Controller::join_links($url, $action);
    }

    public function CurrentUrl(): string
    {
        return $this->Link() . '?' . $this->CurrentQuery();
    }

    // ─── Internal helpers ─────────────────────────────────────────────────────

    public function getManagedModel(): string
    {
        return (string) self::config()->get('managed_model');
    }

    /**
     * The value of a filter as the list is filtered with it (also when it
     * comes from the chosen view): arrays for TreeFilter and
     * MultiSelectFilter, else the request value. Use it in defineColumns()
     * for columns that depend on the chosen filters.
     */
    protected function filterValue(string $name): mixed
    {
        $value = $this->listRequest()->getVar($name);
        foreach ($this->defineFilters()->getFilters() as $filter) {
            if ($filter->getName() === $name && $filter instanceof TreeFilter) {
                return TreeFilter::values($value);
            }
        }
        return $value;
    }

    protected function getQuery()
    {
        $list = $this->defineFilters()->applyAll($this->getBaseList(), $this->listRequest());
        $list = $this->currentListView()?->applyTo($list) ?? $list;
        $list = $this->applySearch($list);
        return $this->applyGroupSort($this->applyColumnSort($list));
    }

    /**
     * Grouped lists (ColumnCollection::groupBy()) on a database field of the
     * model: sorted by that field first, then as before.
     *
     * @template T of DataObject
     * @param DataList<T> $list
     * @return DataList<T>
     */
    protected function applyGroupSort(DataList $list): DataList
    {
        $grouping = $this->Columns()->getGrouping();
        if (!$grouping || !$grouping['sort']) {
            return $list;
        }
        $field = $grouping['field'];
        $table = DataObject::getSchema()->tableForField($list->dataClass(), $field);
        if (!$table) {
            return $list;
        }
        $order = [];
        foreach ($list->dataQuery()->query()->getOrderBy() as $expression => $dir) {
            $order[] = $expression . ' ' . $dir;
        }
        // Records without a value last
        $column = '"' . $table . '"."' . $field . '"';
        array_unshift($order, "CASE WHEN {$column} IS NULL OR {$column} = '' THEN 1 ELSE 0 END ASC", $column . ' ASC');
        return $list->orderBy(implode(', ', $order));
    }

    /**
     * Sorts by the column chosen in the header (?sort=<column>&dir=asc|desc),
     * if that column is sortable.
     */
    protected function applyColumnSort(DataList $list): DataList
    {
        $request = $this->listRequest();
        $name = (string) $request->getVar('sort');
        if ($name === '') {
            return $this->applySearchOrder($list) ?? $this->applyRecentFirst($list);
        }
        foreach ($this->Columns() as $column) {
            if ($column->getName() === $name && $column->isSortable()) {
                return $column->applySort($list, (string) $request->getVar('dir'));
            }
        }
        return $list;
    }

    /**
     * With config recent_first (and recent_views): the member's recently
     * viewed records first (latest first), then the rest in the list's
     * default sort. Only without a chosen column sort and outside list views.
     *
     * @template T of DataObject
     * @param DataList<T> $list
     * @return DataList<T>
     */
    protected function applyRecentFirst(DataList $list): DataList
    {
        if (!static::config()->get('recent_first') || !static::config()->get('recent_views')
            || $this->currentListView()) {
            return $list;
        }
        $ids = RecentView::idsFor($list->dataClass());
        if (!$ids) {
            return $list;
        }
        $table = DataObject::getSchema()->baseDataTable($list->dataClass());
        $cases = '';
        foreach ($ids as $position => $id) {
            $cases .= ' WHEN ' . (int) $id . ' THEN ' . (int) $position;
        }
        $rest = (string) DataObject::singleton($list->dataClass())->config()->get('default_sort');
        $rest = $rest !== '' ? $rest : '"' . $table . '"."ID" ASC';
        return $list->orderBy("CASE \"{$table}\".\"ID\"{$cases} ELSE " . count($ids) . " END ASC, {$rest}");
    }

    /**
     * Header cells of the list: title, and for sortable columns the link that
     * sorts by them (toggling the direction) and the current direction.
     */
    public function ColumnHeaders(): ArrayList
    {
        $request = $this->getRequest();
        $current = (string) $this->listRequest()->getVar('sort');
        $dir = strtolower((string) $this->listRequest()->getVar('dir')) === 'desc' ? 'desc' : 'asc';
        $vars = $request->getVars();
        unset($vars['url'], $vars['start']);
        foreach (array_keys($vars) as $key) {
            if (str_ends_with((string) $key, '_start')) {
                unset($vars[$key]);
            }
        }
        $headers = ArrayList::create();
        foreach ($this->Columns() as $column) {
            $sortable = $column->isSortable();
            $active = $sortable && $current === $column->getName();
            $next = $active && $dir === 'asc' ? 'desc' : 'asc';
            $headers->push(ArrayData::create([
                'Title' => $column->getLabel(),
                'SortLink' => $sortable
                    ? $this->Link() . '?' . http_build_query(array_merge($vars, ['sort' => $column->getName(), 'dir' => $next]))
                    : null,
                'SortDir' => $active ? $dir : null,
                'AriaSort' => $active ? ($dir === 'asc' ? 'ascending' : 'descending') : null,
            ]));
        }
        return $headers;
    }

    /**
     * Unfiltered list of records this controller works on. All records are
     * loaded from it (list, view, edit, save, delete), so restricting it here
     * restricts access everywhere.
     */
    protected function getBaseList(): DataList
    {
        $class = $this->getManagedModel();
        $list = $class::get();
        $this->extend('updateBaseList', $list);
        return $list;
    }

    /**
     * Loads a record from the base list. With check_record_permissions, a
     * record the current user may not access results in a 403.
     *
     * @param string $permission canView, canEdit or canDelete
     */
    /**
     * Whether the member (default: current) may open the record here: access
     * to this controller, the record in its base list, and with
     * check_record_permissions the record's own canView().
     */
    public function canViewRecord(DataObject $record, ?Member $member = null): bool
    {
        if (!$this->canView($member) || !$this->getBaseList()->filter('ID', $record->ID)->exists()) {
            return false;
        }
        return !static::config()->get('check_record_permissions') || $record->canView($member);
    }

    /**
     * Actions bound to a sub-list for the record with the ID, as the list
     * finds it (see sublistActionsFor()); empty if the member may not see it.
     *
     * @param class-string $subControllerClass
     * @return ArrayList<ArrayData>
     */
    public function sublistActionsForID(int $id, string $subControllerClass): ArrayList
    {
        $record = $this->canView() && $id ? $this->getBaseList()->byID($id) : null;
        if (!$record || (static::config()->get('check_record_permissions') && !$record->canView())) {
            return ArrayList::create();
        }
        return $this->sublistActionsFor($record, $subControllerClass);
    }

    protected function findRecord(int $id, string $permission = 'canView'): ?DataObject
    {
        $item = $id ? $this->getBaseList()->byID($id) : null;
        if ($item && static::config()->get('check_record_permissions') && !$item->$permission()) {
            $this->httpError(403);
        }
        return $item;
    }

    /**
     * Whether new records can be added here (button "New" and the add action).
     */
    public function canAdd(): bool
    {
        return static::config()->get('allow_add') !== false && $this->canEdit();
    }

    protected function assertCanCreate(): void
    {
        if (!$this->canAdd()) {
            $this->httpError(403);
        }
        if (static::config()->get('check_record_permissions')
            && !DataObject::singleton($this->getManagedModel())->canCreate()
        ) {
            $this->httpError(403);
        }
    }

    protected function assertDeleteMethod(HTTPRequest $request): void
    {
        if (!static::config()->get('allow_get_delete') && !$request->isDELETE() && !$request->isPOST()) {
            $this->httpError(405);
        }
    }

    /** Hook: mutate $item before it is written. */
    protected function beforeWrite(DataObject $item, array $data): void
    {
        $this->extend('onBeforeWriteRecord', $item, $data);
    }

    /** Hook: react after $item is written. */
    protected function afterWrite(DataObject $item, array $data): void
    {
        $this->extend('onAfterWriteRecord', $item, $data);
    }

    /** Hook: e.g. cascade-delete related records before $item is deleted. */
    protected function beforeDelete(DataObject $item): void
    {
        $this->extend('onBeforeDeleteRecord', $item);
    }

    /** Hook: react after $item is deleted. */
    protected function afterDelete(DataObject $item): void
    {
        $this->extend('onAfterDeleteRecord', $item);
    }

    protected function getItems(): PaginatedList
    {
        $pageLength = (int) (self::config()->get('page_length') ?: 30);
        return PaginatedList::create($this->getQuery(), $this->getRequest())
            ->setPageLength($pageLength);
    }

    protected function resolveBackURL(HTTPRequest $request): string
    {
        $candidate = $request->getHeader('HX-Current-URL') ?: $request->getHeader('Referer');
        if (!$candidate) {
            return $this->Link();
        }
        $parts = parse_url($candidate);
        $path = ($parts['path'] ?? '/') . (isset($parts['query']) ? '?' . $parts['query'] : '');
        $own = '/' . trim($this->Link(), '/');
        if (str_starts_with($path, $own . '/edit') || str_starts_with($path, $own . '/add')) {
            return $this->Link();
        }
        return $path;
    }

    /**
     * The toast after the standard save or delete of $record ($event:
     * 'created', 'saved', 'deleted'), unless record_toasts is off. Override
     * for other wording or to leave some out.
     */
    protected function recordToast(DataObject $record, string $event): void
    {
        if (!static::config()->get('record_toasts')) {
            return;
        }
        $title = trim((string) ($record->hasMethod('Title') ? $record->Title() : $record->getTitle()));
        $params = ['type' => $record->i18n_singular_name(), 'title' => $title];
        $text = match ($event) {
            'created' => $title !== ''
                ? _t(self::class . '.TOAST_CREATED', '{type} "{title}" created.', $params)
                : _t(self::class . '.TOAST_CREATED_UNTITLED', '{type} created.', $params),
            'deleted' => $title !== ''
                ? _t(self::class . '.TOAST_DELETED', '{type} "{title}" deleted.', $params)
                : _t(self::class . '.TOAST_DELETED_UNTITLED', '{type} deleted.', $params),
            default => $title !== ''
                ? _t(self::class . '.TOAST_SAVED', '{type} "{title}" saved.', $params)
                : _t(self::class . '.TOAST_SAVED_UNTITLED', '{type} saved.', $params),
        };
        FrontdeskToast::add($text);
    }

    protected function isHtmxRequest(): bool
    {
        return (bool) $this->getRequest()->getHeader('HX-Request');
    }

    protected function renderPartial(string $template, array $data): HTTPResponse
    {
        $html = $this->renderWith($template, $data);
        return HTTPResponse::create((string) $html, 200)
            ->addHeader('Content-Type', 'text/html');
    }
}
