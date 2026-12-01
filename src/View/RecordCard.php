<?php

namespace Atwx\SilverstripeFrontdeskKit\View;

use SilverStripe\Core\Injector\Injectable;
use SilverStripe\ORM\DataObject;

/**
 * A collapsible card in the left column of a record view with the layout
 * "tabs" (RecordPages::layout()). It holds the same blocks as a record page:
 *
 *   RecordCard::create('family', 'Familie')
 *       ->related(fn ($r) => $r->Family(), FamilyController::class)   // compact view
 *       ->open(false)                                                 // closed at first
 *       ->summary(fn ($r) => $r->Family()->Title);                    // line shown while closed
 *
 * The pencil in the head of the card opens a form in the modal: the form of
 * its groups() (edit/<ID>?page=<key>), else the form of the related() record,
 * or an own dialog with editLink(). Keys of cards and pages share one namespace.
 * A card without any visible content is left out.
 */
class RecordCard
{
    use Injectable;
    use RecordBlocks;

    /**
     * @var bool|callable(DataObject): bool
     */
    private $open = true;

    /**
     * @var callable(DataObject): string|null
     */
    private $summary = null;

    /**
     * @var callable(DataObject, string): ?string|null
     */
    private $editLink = null;

    public function __construct(private string $key, private string $title)
    {
    }

    public function getSegment(): string
    {
        return $this->key;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    /**
     * Whether the card is open when the member has not toggled it yet (the
     * browser remembers the member's choice per card). A callable decides per
     * record, e.g. by its status.
     *
     * @param bool|callable(DataObject): bool $open
     */
    public function open(bool|callable $open = true): static
    {
        $this->open = $open;
        return $this;
    }

    public function isOpenFor(DataObject $record): bool
    {
        return is_callable($this->open) ? (bool) ($this->open)($record) : (bool) $this->open;
    }

    /**
     * Short text shown under the title while the card is closed (plain text,
     * escaped), e.g. "geb. 03.2010 · Klasse 10".
     *
     * @param callable(DataObject): ?string $summary
     */
    public function summary(callable $summary): static
    {
        $this->summary = $summary;
        return $this;
    }

    public function summaryFor(DataObject $record): string
    {
        return $this->summary ? trim((string) ($this->summary)($record)) : '';
    }

    /**
     * Own target of the pencil in the head of the card, loaded into the modal
     * (htmx), e.g. a dialog for content(). The callable gets the record and the
     * URL of the current tab (to return to after saving); null hides the pencil.
     *
     * @param callable(DataObject, string): ?string $editLink
     */
    public function editLink(callable $editLink): static
    {
        $this->editLink = $editLink;
        return $this;
    }

    public function hasEditLink(): bool
    {
        return $this->editLink !== null;
    }

    public function editLinkFor(DataObject $record, string $backUrl): ?string
    {
        return $this->editLink ? (($this->editLink)($record, $backUrl) ?: null) : null;
    }
}
