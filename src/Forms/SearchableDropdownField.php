<?php

namespace Atwx\SilverstripeFrontdeskKit\Forms;

use SilverStripe\Forms\DropdownField;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\SearchableDropdownField as CmsSearchableDropdownField;

class SearchableDropdownField extends DropdownField
{
    /**
     * Relations to tables with more records than this are not offered as a
     * dropdown: the field shows the current record read-only (a form that needs to
     * change such a relation sets up its own field, e.g. a search). Every option
     * would be loaded with its title first; with tens of thousands of records the
     * request runs out of memory.
     */
    private static int $max_options = 1000;

    /**
     * Silverstripe 6 scaffolds has_one relations as React SearchableDropdownFields,
     * which render as empty selects outside the CMS; saving such a form would clear
     * the relation. Replaces them (in place, also inside composite fields) with this
     * field, keeping name, title, value and options; relations to large tables
     * (max_options) read-only with the current record only.
     */
    public static function replaceCmsFields(FieldList $fields): FieldList
    {
        $max = (int) static::config()->get('max_options');
        foreach ($fields->dataFields() as $field) {
            if (!$field instanceof CmsSearchableDropdownField) {
                continue;
            }
            $list = $field->getSourceList();
            if ($list !== null && $max > 0 && $list->count() > $max) {
                $current = (int) $field->getValue() ? $list->byID((int) $field->getValue()) : null;
                $source = $current ? [(int) $current->ID => (string) $current->getTitle()] : [];
                $replacement = static::create($field->getName(), $field->Title(), $source, $field->getValue())
                    ->setHasEmptyDefault(true)
                    ->setEmptyString(_t(self::class . '.EMPTY', '– please choose –'))
                    ->performReadonlyTransformation();
                $fields->replaceField($field->getName(), $replacement);
                continue;
            }
            $replacement = static::create($field->getName(), $field->Title(), $field->getSource(), $field->getValue())
                ->setHasEmptyDefault(true)
                ->setEmptyString(_t(self::class . '.EMPTY', '– please choose –'));
            $fields->replaceField($field->getName(), $replacement);
        }
        return $fields;
    }

    /**
     * An empty has_one is 0: with an empty default, 0 means "none" (unless 0 is
     * one of the options), like the empty string.
     */
    public function getValueForValidation(): mixed
    {
        $value = $this->getValue();
        if ($this->getHasEmptyDefault() && in_array($value, [0, '0'], true) && !array_key_exists(0, $this->getSource())) {
            return null;
        }
        return parent::getValueForValidation();
    }

    public function Field($properties = [])
    {
        return $this->renderWith(self::class);
    }

    public function getOptionsAsJson(): string
    {
        $out = [];
        foreach ($this->getSource() as $value => $label) {
            $out[] = ['value' => (string) $value, 'label' => (string) $label];
        }
        return json_encode($out, JSON_UNESCAPED_UNICODE);
    }

    public function getSelectedLabel(): string
    {
        $source = $this->getSource();
        $val = (string) $this->getValue();
        return isset($source[$val]) ? (string) $source[$val] : '';
    }
}
