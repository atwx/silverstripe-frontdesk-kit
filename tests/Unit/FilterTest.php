<?php

namespace Atwx\SilverstripeFrontdeskKitTests\Unit;

use Atwx\SilverstripeFrontdeskKit\Filter\DateRangeField;
use Atwx\SilverstripeFrontdeskKit\Filter\DateRangeFilter;
use Atwx\SilverstripeFrontdeskKit\Filter\SelectFilter;
use Atwx\SilverstripeFrontdeskKit\Filter\TextFilter;
use SilverStripe\Dev\SapphireTest;
use SilverStripe\i18n\i18n;
use SilverStripe\ORM\DataList;

class FilterTest extends SapphireTest
{
    protected $usesDatabase = false;

    // ─── Base: getters ────────────────────────────────────────────────────────

    public function testGetters(): void
    {
        $filter = TextFilter::create('MyField', 'My Label');

        $this->assertEquals('MyField', $filter->getName());
        $this->assertEquals('My Label', $filter->getLabel());
    }

    public function testApplyIsFluent(): void
    {
        $filter = TextFilter::create('Q', 'Q');
        $this->assertSame($filter, $filter->apply(fn ($l, $v) => $l));
    }

    // ─── applyToList ──────────────────────────────────────────────────────────

    public function testApplyToListSkipsEmptyString(): void
    {
        $list = $this->createMock(DataList::class);
        $list->expects($this->never())->method($this->anything());

        $filter = TextFilter::create('Q', 'Q')
            ->apply(fn () => throw new \Exception('must not be called'));

        $this->assertSame($list, $filter->applyToList($list, ''));
    }

    public function testApplyToListSkipsNull(): void
    {
        $list = $this->createMock(DataList::class);

        $filter = TextFilter::create('Q', 'Q')
            ->apply(fn () => throw new \Exception('must not be called'));

        $this->assertSame($list, $filter->applyToList($list, null));
    }

    public function testApplyToListAcceptsZeroString(): void
    {
        $list = $this->createMock(DataList::class);
        $called = false;

        $filter = TextFilter::create('Q', 'Q')
            ->apply(function ($l, $v) use ($list, &$called) {
                $called = true;
                $this->assertEquals('0', $v);
                return $list;
            });

        $filter->applyToList($list, '0');

        $this->assertTrue($called, 'applyFn must be called for the string "0"');
    }

    public function testApplyToListCallsApplyFnAndReturnsResult(): void
    {
        $input  = $this->createMock(DataList::class);
        $output = $this->createMock(DataList::class);
        $called = false;

        $filter = TextFilter::create('Q', 'Q')
            ->apply(function ($l, $v) use ($input, $output, &$called) {
                $called = true;
                $this->assertSame($input, $l);
                $this->assertEquals('foo', $v);
                return $output;
            });

        $result = $filter->applyToList($input, 'foo');

        $this->assertTrue($called);
        $this->assertSame($output, $result);
    }

    public function testApplyToListReturnsUnmodifiedListWithNoApplyFn(): void
    {
        $list = $this->createMock(DataList::class);
        $filter = TextFilter::create('Q', 'Q');

        $this->assertSame($list, $filter->applyToList($list, 'anything'));
    }

    // ─── TextFilter ───────────────────────────────────────────────────────────

    public function testTextFilterRenderFieldReturnsTextField(): void
    {
        $field = TextFilter::create('Query', 'Search')->renderField();

        $this->assertInstanceOf(\SilverStripe\Forms\TextField::class, $field);
        $this->assertEquals('Query', $field->getName());
        $this->assertEquals('Search', $field->Title());
    }

    // ─── SelectFilter ─────────────────────────────────────────────────────────

    public function testSelectFilterRenderFieldReturnsDropdown(): void
    {
        $field = SelectFilter::create('Status', 'Status')
            ->options(['a' => 'A'])
            ->renderField();

        $this->assertInstanceOf(\SilverStripe\Forms\DropdownField::class, $field);
        $this->assertEquals('Status', $field->getName());
    }

    public function testSelectFilterEmptyOptionIsTranslated(): void
    {
        $locale = i18n::get_locale();
        try {
            i18n::set_locale('en_US');
            $this->assertSame('All', SelectFilter::create('S', 'S')->options(['a' => 'A'])->renderField()->getEmptyString());
            i18n::set_locale('de_DE');
            $this->assertSame('Alle', SelectFilter::create('S', 'S')->options(['a' => 'A'])->renderField()->getEmptyString());
        } finally {
            i18n::set_locale($locale);
        }
    }

    public function testSelectFilterOptionsArrayPassedToField(): void
    {
        $opts = ['foo' => 'Foo', 'bar' => 'Bar'];
        $field = SelectFilter::create('Type', 'Type')->options($opts)->renderField();

        $source = $field->getSource();
        $this->assertArrayHasKey('foo', $source);
        $this->assertArrayHasKey('bar', $source);
    }

    public function testSelectFilterOptionsCallableIsInvokedOnRenderField(): void
    {
        $invoked = false;
        $filter = SelectFilter::create('Status', 'Status')
            ->options(function () use (&$invoked) {
                $invoked = true;
                return ['a' => 'A'];
            });

        $filter->renderField();

        $this->assertTrue($invoked);
    }

    // ─── DateRangeFilter ──────────────────────────────────────────────────────

    public function testDateRangeFilterRenderFieldHasTwoDateFields(): void
    {
        $group = DateRangeFilter::create('Created', 'Created')->renderField();

        $children = $group->FieldList();
        $this->assertEquals(2, $children->count());
        $this->assertInstanceOf(\SilverStripe\Forms\DateField::class, $children->first());
        $this->assertInstanceOf(\SilverStripe\Forms\DateField::class, $children->last());
    }

    public function testDateRangeFilterFieldNamesThePartsForTheTemplate(): void
    {
        $plain = DateRangeFilter::create('Created', 'Created')->renderField();
        $this->assertInstanceOf(DateRangeField::class, $plain);
        $this->assertNull($plain->PeriodField());
        $this->assertSame('Created_From', $plain->FromField()->getName());
        $this->assertSame('Created_To', $plain->ToField()->getName());

        $relative = DateRangeFilter::create('Created', 'Created')->relative()->renderField();
        $this->assertSame('Created_Rel', $relative->PeriodField()->getName());
        $this->assertSame('Created_From', $relative->FromField()->getName());
        $this->assertSame('Created_To', $relative->ToField()->getName());
        $this->assertStringContainsString('fdk-date-range', $relative->extraClass());
    }

    public function testDateRangeFieldOffersPeriodsWithTheirDatesAndLoadedValues(): void
    {
        $field = DateRangeFilter::create('Created', 'Created')->relative(['-4w..0d' => 'Last 4 weeks'])->renderField();
        $field->PeriodField()->setValue('-12w..0d');
        $field->FromField()->setValue('2026-03-01');

        $options = $field->PeriodOptions()->toArray();
        $this->assertSame(['-4w..0d', '-12w..0d'], array_map(fn ($o) => $o->Value, $options));
        $this->assertSame('Last 4 weeks', $options[0]->Label);
        $this->assertSame(DateRangeFilter::resolve('-4w..0d')[0], $options[0]->From);
        $this->assertSame('-12w..0d', $field->PeriodValue());
        $this->assertSame('2026-03-01', $field->FromValue());
        $this->assertSame('', $field->ToValue());
    }

    public function testDateRangeFilterFieldNamesHaveSuffix(): void
    {
        $group = DateRangeFilter::create('Created', 'Created')->renderField();
        $children = $group->FieldList();

        $this->assertEquals('Created_From', $children->first()->getName());
        $this->assertEquals('Created_To', $children->last()->getName());
    }

    public function testDateRangeFilterApplyRangeCallsApplyFn(): void
    {
        $input  = $this->createMock(DataList::class);
        $output = $this->createMock(DataList::class);
        $called = false;

        $filter = DateRangeFilter::create('Created', 'Created')
            ->apply(function ($l, $range) use ($input, $output, &$called) {
                $called = true;
                $this->assertEquals('2025-01-01', $range['from']);
                $this->assertEquals('2025-12-31', $range['to']);
                return $output;
            });

        $result = $filter->applyRange($input, '2025-01-01', '2025-12-31');

        $this->assertTrue($called);
        $this->assertSame($output, $result);
    }

    public function testDateRangeFilterApplyRangeWithNoFnReturnsUnmodifiedList(): void
    {
        $list = $this->createMock(DataList::class);
        $filter = DateRangeFilter::create('Created', 'Created');

        $this->assertSame($list, $filter->applyRange($list, '2025-01-01', null));
    }

    public function testDateRangeFilterApplyToListReturnsUnmodifiedList(): void
    {
        $list = $this->createMock(DataList::class);
        $filter = DateRangeFilter::create('Created', 'Created');

        // applyToList is a no-op on DateRangeFilter; range is handled via applyRange
        $this->assertSame($list, $filter->applyToList($list, '2025-01-01'));
    }

    // ─── SelectFilter: options() fluent ───────────────────────────────────────

    public function testSelectFilterOptionsIsFluent(): void
    {
        $filter = SelectFilter::create('Status', 'Status');
        $this->assertSame($filter, $filter->options(['a' => 'A']));
    }
}
