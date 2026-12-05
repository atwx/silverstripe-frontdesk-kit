<?php

namespace Atwx\SilverstripeFrontdeskKitTests\Unit;

use Atwx\SilverstripeFrontdeskKit\Controller\FrontdeskController;
use Atwx\SilverstripeFrontdeskKit\Export\XlsxStream;
use Atwx\SilverstripeFrontdeskKit\Forms\SearchableDropdownField;
use Atwx\SilverstripeFrontdeskKit\Table\ColumnCollection;
use PhpOffice\PhpSpreadsheet\IOFactory;
use SilverStripe\Core\Config\Config;
use SilverStripe\Dev\SapphireTest;
use SilverStripe\Dev\TestOnly;
use SilverStripe\Forms\LookupField;
use SilverStripe\ORM\DataObject;

/**
 * @property ?string $Name
 */
class LargeDataPerson extends DataObject implements TestOnly
{
    private static string $table_name = 'FDK_LargeDataPerson';
    private static array $db = ['Name' => 'Varchar'];
}

/**
 * @property int $PersonID
 * @method LargeDataPerson Person()
 */
class LargeDataNote extends DataObject implements TestOnly
{
    private static string $table_name = 'FDK_LargeDataNote';
    private static array $db = ['Text' => 'Varchar'];
    private static array $has_one = ['Person' => LargeDataPerson::class];
}

class LargeDataPersonController extends FrontdeskController implements TestOnly
{
    private static string $managed_model = LargeDataPerson::class;
    private static string $url_segment = 'large-people';

    /** @var list<int> */
    public array $chunkSizes = [];

    public function canView($member = null): bool
    {
        return true;
    }

    public function streams(iterable $items): bool
    {
        return $this->streamsExport($items);
    }

    /**
     * @return list<DataObject>
     */
    public function rows(): array
    {
        return iterator_to_array($this->exportRows(LargeDataPerson::get()->sort('ID')), false);
    }

    protected function exportChunk(\SilverStripe\ORM\DataList $chunk): array
    {
        $records = parent::exportChunk($chunk);
        $this->chunkSizes[] = count($records);
        return $records;
    }
}

/**
 * Exports and forms with many records: large exports are streamed in chunks
 * (constant memory), relations to large tables are no dropdown of all records.
 */
class LargeDataTest extends SapphireTest
{
    protected $usesDatabase = true;

    protected static $extra_dataobjects = [LargeDataPerson::class, LargeDataNote::class];

    public function testLargeExportsAreStreamedInChunks(): void
    {
        foreach (range(1, 7) as $i) {
            LargeDataPerson::create(['Name' => 'Person ' . $i])->write();
        }
        Config::modify()->set(LargeDataPersonController::class, 'export_stream_rows', 5);
        Config::modify()->set(LargeDataPersonController::class, 'export_chunk_size', 3);
        $controller = LargeDataPersonController::create();
        $this->assertTrue($controller->streams(LargeDataPerson::get()), '7 rows: streamed');
        $this->assertFalse($controller->streams(LargeDataPerson::get()->limit(4)), '4 rows: PhpSpreadsheet');
        $this->assertTrue($controller->streams((fn () => yield from [])()), 'not countable: streamed');
        Config::modify()->set(LargeDataPersonController::class, 'export_stream_rows', 0);
        $this->assertFalse($controller->streams(LargeDataPerson::get()), '0: never');

        $rows = $controller->rows();
        $this->assertSame(array_map(fn ($i) => 'Person ' . $i, range(1, 7)), array_map(fn ($p) => $p->Name, $rows));
        $this->assertSame([3, 3, 1], $controller->chunkSizes, 'loaded in chunks');
    }

    public function testStreamWritesTheSheetOfTheExport(): void
    {
        $columns = ColumnCollection::create()
            ->make('Name', 'Name')->width(30)->end()
            ->make('Note', 'Bemerkung')->format(fn ($value, $record) => '<b>Text</b> von ' . $record->Name)->end();
        $people = [];
        foreach (range(1, 3) as $i) {
            $people[] = LargeDataPerson::create(['Name' => 'Person ' . $i]);
        }
        $file = tempnam(sys_get_temp_dir(), 'fdk') . '.xlsx';
        XlsxStream::write($people, $columns, $file);

        $sheet = IOFactory::load($file)->getActiveSheet();
        unlink($file);
        $this->assertSame([['Name', 'Bemerkung'], ['Person 1', 'Text von Person 1'], ['Person 2', 'Text von Person 2'],
            ['Person 3', 'Text von Person 3']], $sheet->toArray());
        $this->assertTrue($sheet->getStyle('A1')->getFont()->getBold(), 'bold header');
        $this->assertSame('A2', $sheet->getFreezePane(), 'header frozen');
        $this->assertSame('A1:B4', $sheet->getAutoFilter()->getRange());
        $this->assertEqualsWithDelta(30.0, $sheet->getColumnDimension('A')->getWidth(), 1.0, 'width of the column');
        $this->assertGreaterThan(15.0, $sheet->getColumnDimension('B')->getWidth(), 'fitted to the content');
    }

    public function testRelationsToLargeTablesAreReadOnly(): void
    {
        foreach (range(1, 4) as $i) {
            LargeDataPerson::create(['Name' => 'Person ' . $i])->write();
        }
        $person = LargeDataPerson::get()->find('Name', 'Person 3');
        $note = LargeDataNote::create(['PersonID' => $person->ID]);

        $field = SearchableDropdownField::replaceCmsFields($note->scaffoldFormFields())->dataFieldByName('PersonID');
        $this->assertInstanceOf(SearchableDropdownField::class, $field, 'small table: a dropdown');
        $this->assertCount(4, $field->getSource());

        Config::modify()->set(SearchableDropdownField::class, 'max_options', 3);
        $field = SearchableDropdownField::replaceCmsFields($note->scaffoldFormFields())->dataFieldByName('PersonID');
        $this->assertInstanceOf(LookupField::class, $field, 'large table: read-only');
        $this->assertSame([$person->ID => 'Person 3'], $field->getSource(), 'only the current record');
        $this->assertStringContainsString('Person 3', (string) $field->Field());
    }
}
