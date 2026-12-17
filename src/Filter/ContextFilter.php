<?php

namespace Atwx\SilverstripeFrontdeskKit\Filter;

use SilverStripe\Forms\FormField;
use SilverStripe\Forms\HiddenField;

/**
 * The context a list is opened for, e.g. the record other records are picked
 * for (?pick=<ID>): applied like a filter, but nothing the user chose. It has
 * no field in the panel, no chip and does not count as active; views, "Clear
 * filters" and the links of the chips keep it, saved views do not store it.
 */
class ContextFilter extends Filter
{
    public static function create(string $name, string $label = ''): static
    {
        return new static($name, $label);
    }

    public function isContext(): bool
    {
        return true;
    }

    public function renderField(): FormField
    {
        return HiddenField::create($this->name, $this->label);
    }
}
