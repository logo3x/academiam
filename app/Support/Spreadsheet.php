<?php

namespace App\Support;

use OpenSpout\Common\Entity\Cell\NumericCell;
use OpenSpout\Common\Entity\Cell\StringCell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Reader\XLSX\Reader;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\StreamedResponse;

class Spreadsheet
{
    /**
     * Los textos se escriben siempre como texto: así un nombre que empiece por "="
     * no se ejecuta como fórmula al abrir el archivo.
     *
     * @param  list<string>  $headings
     * @param  iterable<list<string|int|null>>  $rows
     */
    public static function download(string $filename, array $headings, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($headings, $rows): void {
            $path = tempnam(sys_get_temp_dir(), 'xlsx');

            try {
                $writer = new Writer;
                $writer->openToFile($path);
                $writer->addRow(self::row($headings, (new Style)->setFontBold()));

                foreach ($rows as $row) {
                    $writer->addRow(self::row($row));
                }

                $writer->close();
                readfile($path);
            } finally {
                @unlink($path);
            }
        }, $filename, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    /**
     * Lee la primera hoja, sin el encabezado. La clave es el número de fila en Excel.
     *
     * @return array<int, list<string>>
     */
    public static function read(string $path, int $columns, int $maxRows): array
    {
        $reader = new Reader;
        $reader->open($path);
        $rows = [];

        try {
            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $number => $row) {
                    if ($number === 1) {
                        continue;
                    }

                    $values = array_map(
                        fn (mixed $value): string => is_scalar($value) ? trim((string) $value) : '',
                        array_slice(array_pad($row->toArray(), $columns, ''), 0, $columns),
                    );

                    if (implode('', $values) !== '') {
                        $rows[$number] = $values;
                    }

                    if (count($rows) > $maxRows) {
                        break 2;
                    }
                }

                break;
            }
        } finally {
            $reader->close();
        }

        return $rows;
    }

    /** @param list<string|int|null> $values */
    private static function row(array $values, ?Style $style = null): Row
    {
        return new Row(array_map(
            fn (string|int|null $value) => is_int($value) ? new NumericCell($value, $style) : new StringCell((string) $value, $style),
            $values,
        ));
    }
}
