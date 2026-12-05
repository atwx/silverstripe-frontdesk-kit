<?php

namespace Atwx\SilverstripeFrontdeskKit\Export;

use Atwx\SilverstripeFrontdeskKit\Table\ColumnCollection;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\AutoFilter;
use OpenSpout\Writer\XLSX\Entity\SheetView;
use OpenSpout\Writer\XLSX\Options;
use OpenSpout\Writer\XLSX\Writer;
use SilverStripe\ORM\DataObject;

/**
 * Writes an export as xlsx row by row (OpenSpout), with the same sheet as the
 * PhpSpreadsheet export: a bold, frozen header row with an autofilter, column
 * widths from Column::width() or fitted to the header and the first rows, values
 * as text. Memory does not grow with the number of rows.
 *
 * Works with OpenSpout 4 (PHP 8.3) and 5 (PHP 8.4+), which build styles and
 * sheet views differently.
 */
class XlsxStream
{
    /** Rows read before writing, to fit the column widths to their content. */
    public const int SAMPLE_ROWS = 100;

    private const float MAX_FITTED_WIDTH = 60.0;

    /**
     * @param iterable<DataObject> $items
     */
    public static function write(iterable $items, ColumnCollection $columns, string $target): void
    {
        $labels = [];
        foreach ($columns as $column) {
            $labels[] = (string) $column->getLabel();
        }
        $rows = self::values($items, $columns);

        // Column widths must precede the rows in the file: fitted to a sample
        $sample = [];
        while ($rows->valid() && count($sample) < self::SAMPLE_ROWS) {
            $sample[] = $rows->current();
            $rows->next();
        }
        $options = new Options();
        $index = 1;
        foreach ($columns as $column) {
            $width = $column->getWidth() ?? self::fittedWidth($labels[$index - 1], array_column($sample, $index - 1));
            $options->setColumnWidth($width, $index);
            $index++;
        }

        $writer = new Writer($options);
        $writer->openToFile($target);
        $sheet = $writer->getCurrentSheet();
        $sheet->setSheetView(self::frozenHeader());
        $writer->addRow(Row::fromValuesWithStyle($labels, self::bold()));
        $count = 0;
        foreach ($sample as $values) {
            $writer->addRow(Row::fromValues($values));
            $count++;
        }
        while ($rows->valid()) {
            $writer->addRow(Row::fromValues($rows->current()));
            $count++;
            $rows->next();
        }
        if ($labels !== []) {
            $sheet->setAutoFilter(new AutoFilter(0, 1, count($labels) - 1, max(1, $count + 1)));
        }
        $writer->close();
    }

    /**
     * The export values of each record, as text.
     *
     * @param iterable<DataObject> $items
     * @return \Generator<int, list<string>>
     */
    private static function values(iterable $items, ColumnCollection $columns): \Generator
    {
        foreach ($items as $item) {
            $values = [];
            foreach ($columns as $column) {
                $values[] = (string) $column->exportValue($item);
            }
            yield $values;
        }
    }

    /**
     * Width in characters as Excel's "fit to content": the longest line of the
     * header and the sample, plus a margin, at most MAX_FITTED_WIDTH.
     *
     * @param list<string> $values
     */
    private static function fittedWidth(string $label, array $values): float
    {
        $longest = 0;
        foreach ([$label, ...$values] as $value) {
            foreach (explode("\n", $value) as $line) {
                $longest = max($longest, mb_strlen($line));
            }
        }
        return min(self::MAX_FITTED_WIDTH, max(8.0, $longest + 2.0));
    }

    private static function bold(): Style
    {
        // OpenSpout 4: setters; OpenSpout 5: constructor arguments
        return method_exists(Style::class, 'setFontBold') ? (new Style())->setFontBold() : new Style(fontBold: true);
    }

    private static function frozenHeader(): SheetView
    {
        return method_exists(SheetView::class, 'setFreezeRow') ? (new SheetView())->setFreezeRow(2) : new SheetView(freezeRow: 2);
    }
}
