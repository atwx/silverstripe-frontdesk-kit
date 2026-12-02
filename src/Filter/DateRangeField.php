<?php

namespace Atwx\SilverstripeFrontdeskKit\Filter;

use SilverStripe\Forms\FieldGroup;
use SilverStripe\Forms\FormField;
use SilverStripe\Model\ArrayData;
use SilverStripe\Model\List\ArrayList;

/**
 * Fields of a DateRangeFilter as one control (template
 * Filter/DateRangeField_holder): a button shows the range ("01.03.2026 –
 * 31.03.2026", "last 12 weeks") and opens a panel with a switch between
 * periods relative to today (with DateRangeFilter::relative()) and dates
 * from – to. The values go into hidden inputs named like the child fields
 * (<Name>_Rel, <Name>_From, <Name>_To); the child fields only carry the
 * names and the values loaded into the form.
 */
class DateRangeField extends FieldGroup
{
    public function __construct(string $title, ?FormField $period, FormField $from, FormField $to)
    {
        parent::__construct($title, array_values(array_filter([$period, $from, $to])));
        $this->addExtraClass('fdk-date-range');
    }

    public function PeriodField(): ?FormField
    {
        $field = $this->FieldList()->first();
        return $field instanceof RelativeRangeField ? $field : null;
    }

    public function FromField(): ?FormField
    {
        $fields = $this->FieldList()->toArray();
        return $fields[count($fields) - 2] ?? null;
    }

    public function ToField(): ?FormField
    {
        return $this->FieldList()->last();
    }

    /**
     * The periods to choose: value, label and the dates as of today (so
     * switching to dates starts from the chosen period).
     *
     * @return ArrayList<ArrayData>
     */
    // phpcs:ignore PSR1.Methods.CamelCapsMethodName.NotCamelCaps -- template method
    public function PeriodOptions(): ArrayList
    {
        $options = ArrayList::create();
        $period = $this->PeriodField();
        if (!$period) {
            return $options;
        }
        foreach ($period->getSource() as $value => $label) {
            $value = (string) $value;
            if ($value === '') {
                continue;
            }
            $range = DateRangeFilter::resolve($value);
            $options->push(ArrayData::create([
                'Value' => $value,
                'Label' => $label,
                'From' => $range[0] ?? '',
                'To' => $range[1] ?? '',
            ]));
        }
        return $options;
    }

    /**
     * Value of a child field as sent in the request (dates as Y-m-d).
     */
    private function childValue(?FormField $field): string
    {
        return $field ? trim((string) $field->dataValue()) : '';
    }

    // phpcs:ignore PSR1.Methods.CamelCapsMethodName.NotCamelCaps -- template method
    public function PeriodValue(): string
    {
        return $this->childValue($this->PeriodField());
    }

    // phpcs:ignore PSR1.Methods.CamelCapsMethodName.NotCamelCaps -- template method
    public function FromValue(): string
    {
        return $this->childValue($this->FromField());
    }

    // phpcs:ignore PSR1.Methods.CamelCapsMethodName.NotCamelCaps -- template method
    public function ToValue(): string
    {
        return $this->childValue($this->ToField());
    }

    /**
     * Texts of the control for the script: "from {date}", "to {date}" and
     * the text while nothing is chosen.
     */
    // phpcs:ignore PSR1.Methods.CamelCapsMethodName.NotCamelCaps -- template method
    public function FromDateText(): string
    {
        return _t(DateRangeFilter::class . '.FROM_DATE', 'from {date}');
    }

    // phpcs:ignore PSR1.Methods.CamelCapsMethodName.NotCamelCaps -- template method
    public function ToDateText(): string
    {
        return _t(DateRangeFilter::class . '.TO_DATE', 'to {date}');
    }
}
