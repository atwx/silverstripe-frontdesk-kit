<?php

namespace Atwx\SilverstripeFrontdeskKit\Controller;

use Atwx\SilverstripeFrontdeskKit\Forms\FieldLayout;
use Atwx\SilverstripeFrontdeskKit\View\RecordCard;
use Atwx\SilverstripeFrontdeskKit\View\RecordPage;
use Atwx\SilverstripeFrontdeskKit\View\RecordPages;
use Atwx\SilverstripeFrontdeskKit\View\RecordSwitcher;
use SilverStripe\Control\Controller;
use SilverStripe\Model\List\ArrayList;
use SilverStripe\Model\ArrayData;
use SilverStripe\ORM\DataObject;
use SilverStripe\ORM\FieldType\DBHTMLText;

/**
 * Record pages ("sub views") of a FrontdeskController: sidebar, header,
 * page-wise editing and embedded views of related records. See RecordPage.
 */
trait RecordPagesTrait
{
    /**
     * Pages ("sub views") of the record view, shown in a sidebar; null = one page
     * with all fields (default). See RecordPage.
     */
    protected function defineRecordPages(DataObject $record): ?RecordPages
    {
        return null;
    }

    /**
     * Label/value rows shown in the header of every page of a record view with
     * record pages (e.g. status and phase). Null = none.
     *
     * @return ArrayList<ArrayData>|null
     */
    protected function defineHeaderFields(DataObject $record): ?ArrayList
    {
        return null;
    }

    /**
     * Status entries shown on the right of the header in the layout 'tabs',
     * one per row (several for records with phases): ArrayData with Title
     * (label), Value and optional Color (a DaisyUI badge color such as
     * 'primary', 'warning'). Null = none.
     *
     * @return ArrayList<ArrayData>|null
     */
    protected function defineHeaderStatus(DataObject $record): ?ArrayList
    {
        return null;
    }

    /**
     * Rows of the compact view of a record, shown when another record's card
     * holds it (RecordCard::related()): ArrayData with Label, Value and Type
     * ('text' or 'html') as in the record view. Default: the first four
     * visible rows with a value.
     *
     * @return ArrayList<ArrayData>
     */
    protected function defineCompactFields(DataObject $record): ArrayList
    {
        $layout = $this->defineFieldLayout($record);
        $rows = [];
        if ($layout) {
            foreach ($layout->viewGroups($this->viewFieldRows($record)) as $group) {
                array_push($rows, ...$group->Rows->toArray());
            }
        } else {
            $rows = $this->defineViewFields($record)->toArray();
        }
        $rows = array_values(array_filter($rows, fn ($row) => self::rowHasValue($row)));
        return ArrayList::create(array_slice($rows, 0, 4));
    }

    /**
     * Whether a view row shows a value (empty strings and dashes do not).
     */
    protected static function rowHasValue(mixed $row): bool
    {
        $value = $row instanceof ArrayData ? $row->getField('Value') : null;
        $text = trim(html_entity_decode(strip_tags(str_replace(['<br>', '<br/>', '<br />'], ' ', (string) $value))));
        return $text !== '' && $text !== '-' && $text !== '–';
    }

    /**
     * URL of an image shown at the top of the record sidebar (e.g. a photo).
     */
    protected function defineRecordImage(DataObject $record): ?string
    {
        return null;
    }

    /**
     * Field layout of the edit form and of saving: the record's layout, limited to
     * the groups of the requested record page (?page=<segment> on the form,
     * RecordPage in the submitted data), so a page edits only its own fields.
     */
    protected function formLayout(?DataObject $record): ?FieldLayout
    {
        $layout = $this->defineFieldLayout($record);
        $page = $record ? $this->requestedRecordPage($record) : null;
        if ($layout && $page) {
            return $layout->onlyGroups($page->groupKeys());
        }
        return $layout;
    }

    /**
     * The page or card whose groups the edit form holds (?page=<key>), if any.
     */
    protected function requestedRecordPage(DataObject $record): RecordPage|RecordCard|null
    {
        $request = $this->getRequest();
        $segment = (string) ($request->isPOST() ? $request->postVar('RecordPage') : $request->getVar('page'));
        if ($segment === '') {
            return null;
        }
        $page = $this->defineRecordPages($record)?->findEditable($segment, $this->defineFieldLayout($record));
        return $page && $page->groupKeys() ? $page : null;
    }

    /**
     * Data of a record view with record pages: sidebar, header and the blocks of
     * the current page (404 for an unknown or hidden page).
     *
     * @return array<string, mixed>
     */
    protected function recordPageView(DataObject $item, RecordPages $pages, string $segment, string $title): array
    {
        $visible = array_values(array_filter(
            $pages->getPages(),
            fn (RecordPage $page) => $this->recordPageIsVisible($item, $page)
        ));
        $current = $visible[0] ?? null;
        $focusCard = null;
        if ($segment !== '') {
            $current = null;
            foreach ($visible as $page) {
                if ($page->getSegment() === $segment) {
                    $current = $page;
                }
            }
            // A key that is a card now (old links to a page): the start page, the card open and in view.
            if (!$current && $pages->isTabs()) {
                foreach ($pages->getCards($this->defineFieldLayout($item)) as $card) {
                    if ($card->getSegment() === $segment && $this->recordBlocksAreVisible($item, $card->getBlocks())) {
                        $current = $visible[0] ?? null;
                        $focusCard = $segment;
                    }
                }
            }
        }
        if (!$current) {
            $this->httpError(404);
        }

        $sidebar = ArrayList::create();
        foreach ($pages->getItems() as $entry) {
            if ($entry instanceof RecordPage) {
                if (!in_array($entry, $visible, true)) {
                    continue;
                }
                $sidebar->push(ArrayData::create([
                    'Type' => 'page',
                    'Title' => $entry->getTitle(),
                    'Link' => $this->recordPageLink($item, $entry),
                    'Active' => $entry === $current,
                ]));
            } elseif ($entry instanceof RecordSwitcher) {
                $sidebar->push(ArrayData::create(['Type' => 'switcher', 'Switcher' => $entry]));
            } else {
                $sidebar->push(ArrayData::create(['Type' => 'separator']));
            }
        }

        $viewActions = $this->viewActionsOnPage($item, $current->getSegment());
        $recordActions = $this->recordActionsFor($item, $current->getSegment(), $pages->isTabs());
        // Layout 'tabs': actions bound to pages in a row on top of the page, not in the header
        $pageViewActions = $pages->isTabs()
            ? $this->buttonViewActions($viewActions->filterByCallback(fn ($action) => $this->viewActionPages($action) !== []))
            : ArrayList::create();
        if ($pages->isTabs()) {
            $viewActions = $viewActions->filterByCallback(fn ($action) => $this->viewActionPages($action) === []);
        }
        $data = [
            'Item'             => $item,
            'Title'            => $title,
            'RecordPages'      => $sidebar,
            'CurrentPage'      => ArrayData::create([
                'Title' => $current->getTitle(),
                'Segment' => $current->getSegment(),
                'EditLink' => $this->recordPageEditLink($item, $current),
            ]),
            'PageContent'      => $this->renderRecordPage($item, $current),
            'HeaderFields'     => $this->defineHeaderFields($item),
            'RecordImage'      => $this->defineRecordImage($item),
            'ViewActions'      => $this->buttonViewActions($viewActions),
            'PageViewActions'  => $pageViewActions,
            'PageRecordActions' => $recordActions->filter('OnPage', true),
            'RecordActions'    => $recordActions,
            'MoreMenu'         => $this->recordMoreMenu($item, $viewActions, $recordActions),
            'SubControllerData' => ArrayList::create(),
            'TabsLayout'       => $pages->isTabs(),
        ];
        $data['HasHeaderActions'] = $recordActions->filter('InHeader', true)->count() > 0
            || $data['ViewActions']->count() > 0 || $data['MoreMenu'] !== null;
        if ($pages->isTabs()) {
            $switchers = ArrayList::create();
            foreach ($pages->getSwitchers() as $switcher) {
                if ($switcher->getDisplay() === null) {
                    $switcher->display('select');
                }
                $switchers->push($switcher);
            }
            $data['RecordSwitchers'] = $switchers;
            $data['RecordCards'] = $this->recordCards($item, $pages, $this->recordPageLink($item, $current));
            $data['HeaderStatus'] = $this->defineHeaderStatus($item);
            $data['CardStateKey'] = 'fdk-card:' . static::config()->get('url_segment') . ':';
            $data['FocusCard'] = $focusCard;
        }
        return $data;
    }

    /**
     * View actions (links) of a record page: without the primary "Edit", and
     * only those for the page. An action is bound to pages by its key "Pages"
     * (segment or list) or, if it has a "Name", by record_action_pages.
     */
    protected function viewActionsOnPage(DataObject $item, string $segment): ArrayList
    {
        return $this->defineViewActions($item)->exclude('Primary', true)->filterByCallback(
            function ($action) use ($segment): bool {
                $pages = $this->viewActionPages($action);
                return !$pages || in_array($segment, $pages, true);
            }
        );
    }

    /**
     * Pages a view action is bound to ('Pages', or by its 'Name' in
     * record_action_pages); empty: all.
     *
     * @return array<int, string>
     */
    protected function viewActionPages(mixed $action): array
    {
        $configured = (array) static::config()->get('record_action_pages');
        $map = $action instanceof ArrayData ? $action->toMap() : [];
        $pages = $map['Pages'] ?? null;
        $name = (string) ($map['Name'] ?? '');
        if (!$pages && $name !== '' && isset($configured[$name])) {
            $pages = $configured[$name];
        }
        $pages = is_array($pages) ? $pages : array_filter(array_map('trim', explode(',', (string) $pages)));
        return array_values(array_map('strval', $pages));
    }

    /**
     * Whether a sub-controller list is shown for the record on a record page
     * (subclasses hide lists from some members, e.g. lists only editors may see).
     *
     * @param class-string $class
     */
    protected function canShowSubController(string $class, DataObject $record): bool
    {
        return true;
    }

    protected function recordPageLink(DataObject $record, RecordPage $page): string
    {
        return $this->Link('view/' . $record->ID . '/' . $page->getSegment());
    }

    /**
     * Link to edit the fields of a page, null when it has none the member may write.
     */
    protected function recordPageEditLink(DataObject $record, RecordPage $page): ?string
    {
        $keys = $page->groupKeys();
        if (!$keys || !$this->canEdit()) {
            return null;
        }
        $layout = $this->defineFieldLayout($record);
        if ($layout && !$layout->hasFieldsIn($keys, true)) {
            return null;
        }
        return $this->Link('edit/' . $record->ID) . '?page=' . rawurlencode($page->getSegment())
            . '&BackURL=' . rawurlencode($this->recordPageLink($record, $page));
    }

    protected function recordPageIsVisible(DataObject $record, RecordPage $page): bool
    {
        return $this->recordBlocksAreVisible($record, $page->getBlocks());
    }

    /**
     * Whether any of the blocks shows something for the record (see RecordBlocks).
     *
     * @param array<int, array<string, mixed>> $blocks
     */
    protected function recordBlocksAreVisible(DataObject $record, array $blocks): bool
    {
        foreach ($blocks as $block) {
            switch ($block['type']) {
                case RecordPage::GROUPS:
                    $layout = $this->defineFieldLayout($record);
                    if (!$layout || $layout->hasFieldsIn($block['keys'])) {
                        return true;
                    }
                    break;
                case RecordPage::RELATED:
                    $related = ($block['resolver'])($record);
                    if ($related instanceof DataObject && $related->exists()) {
                        $controller = $this->embeddedController($block['class']);
                        if ($controller->canView()) {
                            return true;
                        }
                    }
                    break;
                case RecordPage::TIMELINE:
                    if ($this->timelineFor($record) !== null) {
                        return true;
                    }
                    break;
                case RecordPage::SUBLIST:
                    if ($this->canShowSubController($block['class'], $record)) {
                        return true;
                    }
                    break;
                default:
                    return true;
            }
        }
        return false;
    }

    protected function renderRecordPage(DataObject $record, RecordPage $page): DBHTMLText
    {
        return $this->renderRecordBlocks($record, $page->getBlocks(), $this->recordPageLink($record, $page), false);
    }

    /**
     * HTML of blocks; $compact for a card: groups as a short list without
     * empty values, related records compact, sub-lists without a heading.
     *
     * @param array<int, array<string, mixed>> $blocks
     */
    protected function renderRecordBlocks(
        DataObject $record,
        array $blocks,
        string $backUrl,
        bool $compact,
        bool $relatedEditInHead = false
    ): DBHTMLText {
        $html = '';
        $firstRelated = true;
        $layout = $this->defineFieldLayout($record);
        foreach ($blocks as $block) {
            switch ($block['type']) {
                case RecordPage::GROUPS:
                    if ($compact) {
                        $rows = $this->cardRows($record, $block['keys']);
                        if ($rows->count()) {
                            $html .= $this->renderWith(
                                'Atwx\\SilverstripeFrontdeskKit\\Includes\\CardFields',
                                ['Rows' => $rows]
                            )->forTemplate();
                        }
                    } elseif ($layout) {
                        $html .= $this->renderWith(
                            'Atwx\\SilverstripeFrontdeskKit\\Includes\\ViewGroups',
                            ['ViewGroups' => $layout->onlyGroups($block['keys'])->viewGroups($this->viewFieldRows($record))]
                        )->forTemplate();
                    } else {
                        $html .= $this->renderWith(
                            'Atwx\\SilverstripeFrontdeskKit\\Includes\\ViewDetail',
                            ['ViewFields' => $this->defineViewFields($record)]
                        )->forTemplate();
                    }
                    break;
                case RecordPage::SUBLIST:
                    if (!$this->canShowSubController($block['class'], $record)) {
                        break;
                    }
                    $sub = singleton($block['class']);
                    $segment = (string) $sub->config()->get('url_segment');
                    $html .= $this->renderWith('Atwx\\SilverstripeFrontdeskKit\\Includes\\SubListBlock', [
                        'Title' => $compact ? '' : ($block['title'] ?? $sub->config()->get('title')),
                        'Segment' => $segment,
                        'Url' => $this->Link($segment . '/' . $record->ID),
                        'Compact' => $compact,
                    ])->forTemplate();
                    break;
                case RecordPage::RELATED:
                    $related = ($block['resolver'])($record);
                    $isFirst = $firstRelated;
                    $firstRelated = false;
                    if ($related instanceof DataObject && $related->exists()) {
                        $controller = $this->embeddedController($block['class']);
                        // The pencil of the first related record is in the head of the card
                        $html .= (string) ($compact
                            ? $controller->compactView((int) $related->ID, $backUrl, !($relatedEditInHead && $isFirst))
                            : $controller->embeddedView((int) $related->ID, $backUrl, (bool) $block['sublists']));
                    }
                    break;
                case RecordPage::TIMELINE:
                    $timeline = $this->timelineFor($record);
                    if ($timeline !== null) {
                        $html .= $this->renderWith('Atwx\\SilverstripeFrontdeskKit\\Includes\\Timeline', [
                            'Timeline' => $timeline,
                            'TimelineTitle' => $this->timelineTitle(),
                        ])->forTemplate();
                    }
                    break;
                case RecordPage::CONTENT:
                    $html .= (string) ($block['renderer'])($record);
                    break;
            }
        }
        return DBHTMLText::create()->setValue($html);
    }

    /**
     * The visible cards of a record view in the layout 'tabs': key, title,
     * content, edit link, open state and the summary shown while closed.
     *
     * @return ArrayList<ArrayData>
     */
    protected function recordCards(DataObject $record, RecordPages $pages, string $backUrl): ArrayList
    {
        $cards = ArrayList::create();
        foreach ($pages->getCards($this->defineFieldLayout($record)) as $card) {
            if (!$this->recordBlocksAreVisible($record, $card->getBlocks())) {
                continue;
            }
            $content = $this->renderRecordBlocks(
                $record,
                $card->getBlocks(),
                $backUrl,
                true,
                !$card->hasEditLink() && !$card->groupKeys()
            );
            $editLink = $this->recordCardEditLink($record, $card, $backUrl);
            $empty = trim(strip_tags((string) $content, '<img><iframe><input>')) === ''
                && !str_contains((string) $content, 'hx-get');
            if ($empty && !$editLink) {
                continue;
            }
            $summary = $card->summaryFor($record);
            if ($summary === '' && $card->groupKeys()) {
                $values = [];
                foreach ($this->cardRows($record, $card->groupKeys()) as $row) {
                    $values[] = trim(html_entity_decode(strip_tags(str_replace('<br>', ' ', (string) $row->Value))));
                }
                $summary = implode(' · ', array_slice($values, 0, 3));
            }
            $cards->push(ArrayData::create([
                'Key' => $card->getSegment(),
                'Title' => $card->getTitle(),
                'Content' => $empty ? null : $content,
                'EditLink' => $editLink,
                'Open' => $card->isOpenFor($record),
                'Summary' => $summary,
            ]));
        }
        return $cards;
    }

    /**
     * Visible rows of the given groups that have a value.
     *
     * @param array<int, string> $keys
     * @return ArrayList<ArrayData>
     */
    protected function cardRows(DataObject $record, array $keys): ArrayList
    {
        $layout = $this->defineFieldLayout($record);
        $rows = ArrayList::create();
        if (!$layout) {
            return $rows;
        }
        foreach ($layout->onlyGroups($keys)->viewGroups($this->viewFieldRows($record)) as $group) {
            foreach ($group->Rows as $row) {
                if (self::rowHasValue($row)) {
                    $rows->push($row);
                }
            }
        }
        return $rows;
    }

    /**
     * Target of the pencil in the head of a card (back to the current tab), null
     * when there is nothing the member may edit: the card's own editLink(), else
     * its groups, else the first related() record (whose compact view then has
     * no pencil of its own).
     */
    protected function recordCardEditLink(DataObject $record, RecordCard $card, string $backUrl): ?string
    {
        if ($card->hasEditLink()) {
            return $card->editLinkFor($record, $backUrl);
        }
        $keys = $card->groupKeys();
        if ($keys) {
            if (!$this->canEdit()) {
                return null;
            }
            $layout = $this->defineFieldLayout($record);
            if ($layout && !$layout->hasFieldsIn($keys, true)) {
                return null;
            }
            return $this->Link('edit/' . $record->ID) . '?page=' . rawurlencode($card->getSegment())
                . '&BackURL=' . rawurlencode($backUrl);
        }
        $block = self::firstRelatedBlock($card->getBlocks());
        if ($block) {
            $related = ($block['resolver'])($record);
            if ($related instanceof DataObject && $related->exists()) {
                return $this->embeddedController($block['class'])->compactEditLink((int) $related->ID, $backUrl);
            }
        }
        return null;
    }

    /**
     * The first related() block of a card, null without one.
     *
     * @param array<int, array<string, mixed>> $blocks
     * @return array<string, mixed>|null
     */
    private static function firstRelatedBlock(array $blocks): ?array
    {
        foreach ($blocks as $block) {
            if ($block['type'] === RecordPage::RELATED) {
                return $block;
            }
        }
        return null;
    }

    /**
     * Link to edit one of this controller's records shown on another record's
     * card (back to $backUrl), null when the member may not edit it.
     */
    public function compactEditLink(int $id, string $backUrl): ?string
    {
        if (!$this->canView() || !$this->canEdit()) {
            return null;
        }
        $record = $this->findRecord($id, 'canView');
        if (!$record || !$record->canEdit()) {
            return null;
        }
        return $this->Link('edit/' . $record->ID) . '?BackURL=' . rawurlencode($backUrl);
    }

    /**
     * Compact view of one of this controller's records on another record's
     * card: title with a link, defineCompactFields() and, with $withEditLink, a
     * pencil (back to $backUrl). Null when the member may not view it.
     */
    public function compactView(int $id, string $backUrl, bool $withEditLink = true): ?DBHTMLText
    {
        if (!$this->canView()) {
            return null;
        }
        $record = $this->findRecord($id, 'canView');
        if (!$record) {
            return null;
        }
        return $this->renderWith('Atwx\\SilverstripeFrontdeskKit\\Includes\\CompactRecord', [
            'Record' => $record,
            'ViewLink' => $this->Link('view/' . $record->ID),
            'EditLink' => $withEditLink ? $this->compactEditLink((int) $record->ID, $backUrl) : null,
            'Rows' => $this->defineCompactFields($record),
        ]);
    }

    /**
     * Another frontdesk controller, set up to render a related record on this page.
     *
     * @param class-string $class
     */
    protected function embeddedController(string $class): FrontdeskController
    {
        /** @var FrontdeskController $controller */
        $controller = $class::create();
        $controller->setRequest($this->getRequest());
        return $controller;
    }

    /**
     * View of one of this controller's records embedded in another record's page:
     * its fields, an edit button (back to $backUrl after saving) and its sub-lists.
     * Null when the record is not in the base list or the member may not view it.
     */
    public function embeddedView(int $id, string $backUrl, bool $withSublists = true): ?DBHTMLText
    {
        if (!$this->canView()) {
            return null;
        }
        $record = $this->findRecord($id, 'canView');
        if (!$record) {
            return null;
        }
        $editLink = $this->canEdit()
            ? $this->Link('edit/' . $record->ID) . '?BackURL=' . rawurlencode($backUrl)
            : null;
        return $this->renderWith('Atwx\\SilverstripeFrontdeskKit\\Includes\\EmbeddedRecord', [
            'Record' => $record,
            'EditLink' => $editLink,
            'Fields' => $this->defineViewContent($record),
            'SubControllerData' => $withSublists ? $this->getSubControllerData($record) : ArrayList::create(),
        ]);
    }
}
