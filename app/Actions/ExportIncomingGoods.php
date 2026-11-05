<?php

namespace App\Actions;

use App\Models\IncomingGood;
use Illuminate\Database\Eloquent\Builder;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Border;
use OpenSpout\Common\Entity\Style\BorderName;
use OpenSpout\Common\Entity\Style\BorderPart;
use OpenSpout\Common\Entity\Style\CellAlignment;
use OpenSpout\Common\Entity\Style\CellVerticalAlignment;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Options;
use OpenSpout\Writer\XLSX\Writer;

class ExportIncomingGoods
{
    /**
     * The exported columns, matching the incoming goods table view.
     *
     * @var list<string>
     */
    public const HEADINGS = ['NO', 'TANGGAL', 'ASAL BARANG', 'PENERIMA', 'SUB KATEGORI', 'KODE', 'NAMA', 'HARGA (RP.)', 'JUMLAH', 'TOTAL (RP.)', 'STATUS'];

    /**
     * Column indexes that describe the whole record and are merged across its item rows.
     *
     * @var list<int>
     */
    private const RECORD_COLUMNS = [0, 1, 2, 3, 4, 10];

    /**
     * Write the given incoming goods to an XLSX file and return its path.
     *
     * @param  Builder<IncomingGood>  $query
     */
    public function handle(Builder $query): string
    {
        $path = tempnam(sys_get_temp_dir(), 'barang-masuk-').'.xlsx';

        $options = new Options;
        $options->setColumnWidth(6, 1);
        $options->setColumnWidth(18, 2);
        $options->setColumnWidth(28, 3, 7);
        $options->setColumnWidth(20, 4, 5);
        $options->setColumnWidth(12, 6);
        $options->setColumnWidth(15, 8, 9, 10, 11);

        $writer = new Writer($options);
        $writer->openToFile($path);

        $border = new Border(
            new BorderPart(BorderName::TOP),
            new BorderPart(BorderName::RIGHT),
            new BorderPart(BorderName::BOTTOM),
            new BorderPart(BorderName::LEFT),
        );
        $headingStyle = new Style(fontBold: true, cellAlignment: CellAlignment::CENTER, border: $border, backgroundColor: 'E2E8F0');
        $textStyle = new Style(cellVerticalAlignment: CellVerticalAlignment::TOP, border: $border);
        $numberStyle = new Style(cellVerticalAlignment: CellVerticalAlignment::TOP, border: $border, format: '#,##0');

        $writer->addRow(Row::fromValuesWithStyle(self::HEADINGS, $headingStyle));

        $currentRow = 2;
        $number = 0;

        foreach ($query->lazy(200) as $incomingGood) {
            $number++;
            $items = $incomingGood->items->isEmpty() ? [null] : $incomingGood->items->all();

            foreach ($items as $index => $item) {
                $isFirstRow = $index === 0;

                $writer->addRow(new Row([
                    Cell::fromValue($isFirstRow ? $number : '', $textStyle),
                    Cell::fromValue($isFirstRow ? $incomingGood->created_at?->format('d/m/Y H:i:s') : '', $textStyle),
                    Cell::fromValue($isFirstRow ? $incomingGood->origin : '', $textStyle),
                    Cell::fromValue($isFirstRow ? $incomingGood->operator->name : '', $textStyle),
                    Cell::fromValue($isFirstRow ? $incomingGood->subCategory->name : '', $textStyle),
                    Cell::fromValue($item?->code, $textStyle),
                    Cell::fromValue($item?->name, $textStyle),
                    Cell::fromValue($item?->price, $numberStyle),
                    Cell::fromValue($item ? "{$item->quantity} {$item->unit}" : null, $textStyle),
                    Cell::fromValue($item?->total, $numberStyle),
                    Cell::fromValue($isFirstRow ? ($incomingGood->is_verified ? 'Terverifikasi' : 'Belum Diverifikasi') : '', $textStyle),
                ]));
            }

            $lastRow = $currentRow + count($items) - 1;

            if ($lastRow > $currentRow) {
                foreach (self::RECORD_COLUMNS as $column) {
                    $options->mergeCells($column, $currentRow, $column, $lastRow);
                }
            }

            $currentRow = $lastRow + 1;
        }

        $writer->close();

        return $path;
    }
}
