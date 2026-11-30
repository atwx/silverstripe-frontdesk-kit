<?php

namespace Atwx\SilverstripeFrontdeskKit\View;

use SilverStripe\Model\ArrayData;
use SilverStripe\Model\List\ArrayList;

/**
 * Fluent builder of Includes/FrontdeskTopbar: the page's title (or a raw HTML
 * "lead", e.g. breadcrumbs), a segmented view switch, a client-side filter or
 * server-side search, and raw HTML slots for view-specific actions and for
 * whatever else a consuming app wants in the action row (e.g. its own
 * date-navigation widget — the kit knows nothing about it, see extra()).
 *
 * Deliberately generic: no date-navigation or "whose entries" person-filter
 * concepts, those are task-management-specific, not a generic UI building
 * block.
 */
final class FrontdeskTopbar
{
    private string $title = '';

    private ?string $note = null;

    private ?string $lead = null;

    /**
     * @var array<int, array{Title: string, Link: string, Active: bool}>
     */
    private array $views = [];

    private ?ArrayData $search = null;

    private string $extra = '';

    private string $actions = '';

    private string $panels = '';

    public static function create(): self
    {
        return new self();
    }

    /**
     * The page's title, with an optional lighter "note" next to it
     * (e.g. a count or a subtitle).
     */
    public function title(string $title, ?string $note = null): self
    {
        $this->title = $title;
        $this->note = $note;
        return $this;
    }

    /**
     * Raw HTML replacing the title area entirely (e.g. breadcrumbs).
     */
    public function lead(string $html): self
    {
        $this->lead = $html;
        return $this;
    }

    /**
     * A segmented view switch: a list of [title, link, active].
     *
     * @param array<int, array{0: string, 1: string, 2: bool}> $views
     */
    public function views(array $views): self
    {
        $this->views = array_map(fn (array $view) => [
            'Title' => (string) ($view[0] ?? ''),
            'Link' => (string) ($view[1] ?? ''),
            'Active' => (bool) ($view[2] ?? false),
        ], $views);
        return $this;
    }

    /**
     * A client-side filter input (filters the page's own content as the
     * member types; see data-topbar-filter in the kit's JS).
     */
    public function filter(?string $placeholder = null): self
    {
        $this->search = ArrayData::create([
            'IsFilter' => true,
            'IsActive' => false,
            'Placeholder' => $placeholder,
        ]);
        return $this;
    }

    /**
     * A server-side GET search form.
     *
     * @param array<string, scalar|null> $hidden extra hidden fields; empty/null values are dropped
     */
    public function search(
        string $action,
        ?string $query,
        array $hidden = [],
        ?string $fields = null,
        bool $active = false,
        ?string $placeholder = null,
        ?string $resetLink = null
    ): self {
        $hiddenFields = ArrayList::create();
        foreach ($hidden as $name => $value) {
            if ($value === null || $value === '') {
                continue;
            }
            $hiddenFields->push(ArrayData::create(['Name' => $name, 'Value' => (string) $value]));
        }
        $this->search = ArrayData::create([
            'IsFilter' => false,
            'Action' => $action,
            'Query' => $query,
            'Hidden' => $hiddenFields,
            'Fields' => $fields,
            'IsActive' => $active,
            'Placeholder' => $placeholder,
            'ResetLink' => $resetLink,
        ]);
        return $this;
    }

    /**
     * Raw HTML of view-specific action buttons.
     */
    public function actions(string $html): self
    {
        $this->actions = $html;
        return $this;
    }

    /**
     * Raw HTML for app-specific controls the kit doesn't know about (e.g. a
     * date-navigation widget built by the consuming app); rendered in the
     * action row before actions().
     */
    public function extra(string $html): self
    {
        $this->extra = $html;
        return $this;
    }

    /**
     * Raw HTML of further panels below the bar, each a
     * <div data-topbar-panel="name" hidden> opened by a
     * <button data-topbar-toggle="name"> in extra() (e.g. picking a person);
     * they behave like the search panel.
     */
    public function panels(string $html): self
    {
        $this->panels = $html;
        return $this;
    }

    public function data(): ArrayData
    {
        return ArrayData::create([
            'Title' => $this->title,
            'Note' => $this->note,
            'Lead' => $this->lead,
            'Views' => ArrayList::create($this->views),
            'Search' => $this->search,
            'Extra' => $this->extra,
            'Actions' => $this->actions,
            'Panels' => $this->panels,
        ]);
    }
}
