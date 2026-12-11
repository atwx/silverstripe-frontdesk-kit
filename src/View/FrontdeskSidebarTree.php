<?php

namespace Atwx\SilverstripeFrontdeskKit\View;

use SilverStripe\Model\ArrayData;
use SilverStripe\Model\List\ArrayList;
use SilverStripe\Model\ModelData;

/**
 * A tree in the sidebar (docs/sidebar-tree.md), e.g. the pages of a space: as a
 * section's `Tree`, rendered by Includes/FrontdeskSidebarTree as nested entries,
 * open down to the current node. With withWunderbaum() (or editable()) the
 * browser turns it into a Wunderbaum tree (client/src/js/tree.js, a bundle of its
 * own): keyboard, quick search, and when editable drag and drop, renaming and a
 * context menu with the app's actions.
 *
 *   FrontdeskSidebarTree::create($rows)
 *       ->editable($canEdit, $securityID)
 *       ->withRootID($rootID)
 *       ->withAddLink('s/handbuch/new', 'Neue Seite')
 *       ->withAction('open', 'Öffnen')
 *       ->withAction('event', 'Unterseite anlegen', 'new', ['editable' => true]);
 *
 * Rows: id, title, link, current, version (base version for moves and renames),
 * icon (optional name, e.g. "database": CSS class fdk-tree-icon-<name>),
 * children (rows again); ArrayData/ArrayList with the same fields (any case) too.
 */
class FrontdeskSidebarTree extends ModelData
{
    /** @var list<array<string, mixed>> */
    private array $rows;

    private bool $editable = false;

    private bool $wunderbaum = false;

    private string $securityID = '';

    private int $rootID = 0;

    private ?string $addLink = null;

    private string $addTitle = '';

    private string $addAttribute = '';

    /** @var list<array<string, mixed>> */
    private array $actions = [];

    public function __construct(iterable $rows = [])
    {
        parent::__construct();
        $this->rows = static::normalise($rows);
    }

    /**
     * Drag and drop, renaming and the actions marked `editable` (on Wunderbaum);
     * the server still checks every change.
     */
    public function editable(bool $editable = true, string $securityID = ''): static
    {
        $this->editable = $editable;
        $this->securityID = $securityID;
        if ($editable) {
            $this->wunderbaum = true;
        }
        return $this;
    }

    /** Wunderbaum without editing: keyboard, quick search, the read-only actions. */
    public function withWunderbaum(bool $on = true): static
    {
        $this->wunderbaum = $on;
        return $this;
    }

    /**
     * The parent for drops at the top level (e.g. a space's single root page whose
     * children the tree lists); 0: nothing may be dropped there.
     */
    public function withRootID(int $id): static
    {
        $this->rootID = $id;
        return $this;
    }

    /**
     * "New page" below the tree. $attribute: one bare attribute on the link for
     * the app's scripts, e.g. 'data-fb-modal' to open it in a dialog.
     */
    public function withAddLink(string $link, string $title, string $attribute = ''): static
    {
        $this->addLink = $link;
        $this->addTitle = $title;
        $this->addAttribute = preg_match('/^[a-z][a-z0-9-]*$/', $attribute) ? $attribute : '';
        return $this;
    }

    /**
     * An entry of the context menu (Wunderbaum only), in this order.
     * $type: open, rename, link, event, post (see client/src/js/tree.js);
     * $action: the node's URL segment (<link>/<action>) for link, event and post.
     * $options: editable (only in editable trees; rename always), danger (red),
     * confirm (question before a post, {title} is the node's), remove (a post
     * that takes the node away; the answer's `redirect` when it was current).
     *
     * @param array{editable?: bool, danger?: bool, confirm?: string, remove?: bool} $options
     */
    public function withAction(string $type, string $title, string $action = '', array $options = []): static
    {
        $this->actions[] = [
            'type' => $type,
            'title' => $title,
            'action' => $action,
            'editable' => $type === 'rename' || !empty($options['editable']),
            'danger' => !empty($options['danger']),
            'confirm' => (string) ($options['confirm'] ?? ''),
            'remove' => !empty($options['remove']),
            // A right click on the row's icon runs this action directly.
            'icon' => !empty($options['icon']),
        ];
        return $this;
    }

    public function IsEditable(): bool
    {
        return $this->editable;
    }

    public function Enhanced(): bool
    {
        return $this->wunderbaum;
    }

    public function AddLink(): ?string
    {
        return $this->addLink;
    }

    public function AddTitle(): string
    {
        return $this->addTitle;
    }

    public function AddAttribute(): string
    {
        return $this->addAttribute;
    }

    public function Count(): int
    {
        return count($this->rows);
    }

    /**
     * The nodes for the template: Title, Link, Current, InPath (the current node
     * is in it or below), Children.
     */
    public function Items(): ArrayList
    {
        $convert = function (array $rows) use (&$convert): ArrayList {
            return ArrayList::create(array_map(
                static fn (array $row): ArrayData => ArrayData::create([
                    'ID' => $row['id'],
                    'Title' => $row['title'],
                    'Link' => $row['link'],
                    'Current' => $row['current'],
                    'InPath' => $row['inPath'],
                    'Icon' => $row['icon'],
                    'Children' => $convert($row['children']),
                ]),
                $rows
            ));
        };
        return $convert($this->rows);
    }

    /**
     * What tree.js needs, as JSON for a <script type="application/json"> (no
     * code, so a CSP without inline scripts lets it be).
     */
    public function ConfigJSON(): string
    {
        $convert = function (array $rows) use (&$convert): array {
            $nodes = [];
            foreach ($rows as $row) {
                $node = [
                    'title' => $row['title'],
                    'key' => (string) $row['id'],
                    'link' => $row['link'],
                    'version' => $row['version'],
                    'current' => $row['current'],
                    'expanded' => $row['inPath'] && $row['children'] !== [],
                ];
                if ($row['icon'] !== '') {
                    // A class name: Wunderbaum renders <i class="wb-icon …">.
                    $node['icon'] = 'fdk-tree-icon fdk-tree-icon-' . $row['icon'];
                }
                if ($row['children'] !== []) {
                    $node['children'] = $convert($row['children']);
                }
                $nodes[] = $node;
            }
            return $nodes;
        };
        $t = static fn (string $key, string $default): string => _t(self::class . '.' . $key, $default);
        return (string) json_encode([
            'source' => $convert($this->rows),
            'editable' => $this->editable,
            'rootId' => (string) $this->rootID,
            'securityId' => $this->securityID,
            // Read-only trees get only the read-only actions.
            'actions' => array_values(array_filter($this->actions, fn (array $a): bool => $this->editable || !$a['editable'])),
            'labels' => [
                'loading' => $t('LOADING', 'Loading …'),
                'loadError' => $t('LOAD_ERROR', 'Could not load'),
                'noData' => $t('NO_DATA', 'Nothing here yet'),
                'queryResult' => $t('QUERY_RESULT', '${matches} of ${count}'),
                'noMatch' => $t('NO_MATCH', 'No matches'),
                'matchIndex' => $t('MATCH_INDEX', '${match} of ${matches}'),
                'noDrop' => $t('NO_DROP', 'Nothing can go here.'),
                'forbidden' => $t('FORBIDDEN', 'You may not do that.'),
                'failed' => $t('FAILED', 'That did not work. Please reload the page.'),
            ],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP);
    }

    /**
     * @return list<array{id: string, title: string, link: string, current: bool, version: int, inPath: bool, icon: string, children: list<array<string, mixed>>}>
     */
    protected static function normalise(iterable $rows): array
    {
        $list = [];
        foreach ($rows as $row) {
            $get = static function (string $key) use ($row): mixed {
                foreach ([$key, ucfirst($key), strtoupper($key)] as $name) {
                    $value = is_array($row) ? ($row[$name] ?? null) : ($row instanceof ModelData ? $row->{$name} : null);
                    if ($value !== null) {
                        return $value;
                    }
                }
                return null;
            };
            $children = $get('children');
            $children = is_iterable($children) ? static::normalise($children) : [];
            $current = (bool) $get('current');
            $list[] = [
                'id' => (string) ($get('id') ?? ''),
                'title' => (string) $get('title'),
                'link' => (string) $get('link'),
                'current' => $current,
                'version' => (int) $get('version'),
                'inPath' => $current || (bool) array_filter($children, static fn (array $child): bool => $child['inPath']),
                'icon' => (string) preg_replace('/[^a-z0-9-]/', '', strtolower((string) $get('icon'))),
                'children' => $children,
            ];
        }
        return $list;
    }
}
