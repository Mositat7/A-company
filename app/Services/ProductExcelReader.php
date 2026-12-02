<?php

namespace App\Services;

use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Validation\ValidationException;
use ZipArchive;

class ProductExcelReader
{
    private const RELATIONSHIP_NAMESPACE = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';

    public function __construct(private ProductNameParser $parser) {}

    /**
     * Read the first worksheet and return product rows keyed by their code.
     *
     * @return array{rows: list<array{row: int, code: string, name: string}>, warnings: list<string>}
     */
    public function read(string $path): array
    {
        if ($path === '' || ! is_file($path) || ! is_readable($path)) {
            throw ValidationException::withMessages([
                'file' => 'فایل اکسل قابل خواندن نیست. دوباره تلاش کنید.',
            ]);
        }

        $zip = new ZipArchive;

        if ($zip->open($path) !== true) {
            throw ValidationException::withMessages([
                'file' => 'فایل انتخاب‌شده یک فایل اکسل معتبر نیست.',
            ]);
        }

        try {
            $sheetPath = $this->worksheetPath($zip);
            $rows = $this->rawRows($zip, $sheetPath);
        } finally {
            $zip->close();
        }

        $header = $this->findHeader($rows);
        $codeColumn = $header['code'] ?? 'A';
        $nameColumn = $header['name'] ?? 'B';
        $start = $header !== null ? $header['index'] + 1 : 0;

        if ($header === null && isset($rows[0]) && $this->looksLikeHeader($rows[0]['cells'])) {
            $start = 1;
        }

        $maxRows = max(1, (int) config('catalogue.import.max_rows', 5000));
        $warnings = [];
        $products = [];
        $processed = 0;

        foreach (array_slice($rows, $start) as $row) {
            $code = $this->codeValue($row['cells'][$codeColumn] ?? '');
            $name = $this->parser->normalize($row['cells'][$nameColumn] ?? '');

            if ($code === '' && $name === '') {
                continue;
            }

            if ($code === '' || $name === '') {
                $warnings[] = 'ردیف '.$row['row'].': کد یا نام محصول خالی است و نادیده گرفته شد.';

                continue;
            }

            if (mb_strlen($code) > 80) {
                $warnings[] = 'ردیف '.$row['row'].': کد محصول بیش از ۸۰ نویسه است و نادیده گرفته شد.';

                continue;
            }

            if (isset($products[$code])) {
                $warnings[] = 'کد «'.$code.'» تکراری بود؛ اطلاعات ردیف آخر استفاده شد.';
            }

            $products[$code] = [
                'row' => $row['row'],
                'code' => $code,
                'name' => $name,
            ];

            $processed++;

            if ($processed >= $maxRows) {
                $warnings[] = 'فقط '.$maxRows.' ردیف اول پردازش شد؛ فایل بزرگ‌تر است.';

                break;
            }
        }

        if ($products === []) {
            throw ValidationException::withMessages([
                'file' => $this->emptyFileMessage($warnings),
            ]);
        }

        return [
            'rows' => array_values($products),
            'warnings' => $warnings,
        ];
    }

    /**
     * @return list<array{row: int, cells: array<string, string>}>
     */
    private function rawRows(ZipArchive $zip, string $sheetPath): array
    {
        $xml = $zip->getFromName($sheetPath);

        if ($xml === false) {
            throw ValidationException::withMessages([
                'file' => 'برگهٔ محصولات در فایل اکسل پیدا نشد.',
            ]);
        }

        $dom = $this->loadXml($xml);
        $xpath = new DOMXPath($dom);
        $shared = $this->sharedStrings($zip);
        $rows = [];
        $maxRows = max(1, (int) config('catalogue.import.max_rows', 5000)) + 100;

        foreach ($xpath->query('//*[local-name()="sheetData"]/*[local-name()="row"]') as $row) {
            if (! $row instanceof DOMElement) {
                continue;
            }

            $cells = [];

            foreach ($xpath->query('./*[local-name()="c"]', $row) as $cell) {
                if (! $cell instanceof DOMElement) {
                    continue;
                }

                $reference = $cell->getAttribute('r');
                $column = preg_replace('/\d+/', '', $reference) ?? '';

                if ($column === '') {
                    continue;
                }

                $cells[$column] = $this->cellValue($cell, $xpath, $shared);
            }

            $rows[] = [
                'row' => (int) $row->getAttribute('r'),
                'cells' => $cells,
            ];

            if (count($rows) >= $maxRows) {
                break;
            }
        }

        return $rows;
    }

    /**
     * @return list<string>
     */
    private function sharedStrings(ZipArchive $zip): array
    {
        $xml = $zip->getFromName('xl/sharedStrings.xml');

        if ($xml === false) {
            return [];
        }

        $dom = $this->loadXml($xml);
        $xpath = new DOMXPath($dom);
        $strings = [];

        foreach ($xpath->query('//*[local-name()="si"]') as $item) {
            $strings[] = $item->textContent;
        }

        return $strings;
    }

    /**
     * @param  list<string>  $shared
     */
    private function cellValue(DOMElement $cell, DOMXPath $xpath, array $shared): string
    {
        $type = $cell->getAttribute('t');
        $valueNodes = $xpath->query('./*[local-name()="v"]', $cell);
        $value = $valueNodes->length > 0 ? $valueNodes->item(0)->textContent : '';

        if ($type === 's') {
            return $shared[(int) $value] ?? '';
        }

        if ($type === 'inlineStr') {
            $inline = $xpath->query('./*[local-name()="is"]', $cell);

            return $inline->length > 0 ? $inline->item(0)->textContent : '';
        }

        return $value;
    }

    private function worksheetPath(ZipArchive $zip): string
    {
        $workbookXml = $zip->getFromName('xl/workbook.xml');
        $relationshipsXml = $zip->getFromName('xl/_rels/workbook.xml.rels');

        if ($workbookXml !== false && $relationshipsXml !== false) {
            $workbook = $this->loadXml($workbookXml);
            $workbookXpath = new DOMXPath($workbook);
            $sheet = $workbookXpath->query('//*[local-name()="sheet"]')->item(0);

            if ($sheet instanceof DOMElement) {
                $relationshipId = $sheet->getAttributeNS(self::RELATIONSHIP_NAMESPACE, 'id');

                if ($relationshipId !== '') {
                    $relationships = $this->loadXml($relationshipsXml);
                    $relationshipsXpath = new DOMXPath($relationships);

                    foreach ($relationshipsXpath->query('//*[local-name()="Relationship"]') as $relationship) {
                        if (! $relationship instanceof DOMElement || $relationship->getAttribute('Id') !== $relationshipId) {
                            continue;
                        }

                        $target = ltrim(str_replace('\\', '/', $relationship->getAttribute('Target')), '/');

                        if (str_contains($target, '..')) {
                            break;
                        }

                        $path = str_starts_with($target, 'xl/') ? $target : 'xl/'.$target;

                        if ($zip->locateName($path) !== false) {
                            return $path;
                        }

                        break;
                    }
                }
            }
        }

        if ($zip->locateName('xl/worksheets/sheet1.xml') !== false) {
            return 'xl/worksheets/sheet1.xml';
        }

        for ($index = 0; $index < $zip->numFiles; $index++) {
            $name = $zip->getNameIndex($index);

            if (is_string($name) && preg_match('#^xl/worksheets/sheet\d+\.xml$#', $name) === 1) {
                return $name;
            }
        }

        throw ValidationException::withMessages([
            'file' => 'برگهٔ محصولات در فایل اکسل پیدا نشد.',
        ]);
    }

    /**
     * @param  list<array{row: int, cells: array<string, string>}>  $rows
     * @return array{index: int, code: string, name: string}|null
     */
    private function findHeader(array $rows): ?array
    {
        foreach (array_slice($rows, 0, 10, true) as $index => $row) {
            $codeColumn = null;
            $nameColumn = null;

            foreach ($row['cells'] as $column => $value) {
                $header = $this->headerKey($value);

                if ($header === '') {
                    continue;
                }

                if ($codeColumn === null && $this->isCodeHeader($header)) {
                    $codeColumn = $column;
                }

                if ($nameColumn === null && $this->isNameHeader($header)) {
                    $nameColumn = $column;
                }
            }

            if ($codeColumn !== null && $nameColumn !== null && $codeColumn !== $nameColumn) {
                return [
                    'index' => (int) $index,
                    'code' => (string) $codeColumn,
                    'name' => (string) $nameColumn,
                ];
            }
        }

        return null;
    }

    /**
     * @param  array<string, string>  $cells
     */
    private function looksLikeHeader(array $cells): bool
    {
        foreach ($cells as $value) {
            $header = $this->headerKey($value);

            if ($this->isCodeHeader($header) || $this->isNameHeader($header)) {
                return true;
            }
        }

        return false;
    }

    private function headerKey(string $value): string
    {
        $value = mb_strtolower($this->parser->normalize($value));

        return str_replace([' ', '_', '-', '/'], '', $value);
    }

    private function isCodeHeader(string $header): bool
    {
        return str_contains($header, 'کد')
            || in_array($header, ['code', 'sku', 'productcode', 'productid'], true);
    }

    private function isNameHeader(string $header): bool
    {
        return str_contains($header, 'نام')
            || in_array($header, ['name', 'title', 'productname', 'product'], true);
    }

    private function codeValue(string $value): string
    {
        $value = ltrim(trim($value), "'");
        $value = $this->parser->normalize($value);

        if (preg_match('/^\d+(?:\.\d+)?[Ee][+-]?\d+$/D', $value) === 1) {
            return sprintf('%.0F', (float) $value);
        }

        if (preg_match('/^(\d+)\.0+$/D', $value, $matches) === 1) {
            return $matches[1];
        }

        return $value;
    }

    private function loadXml(string $xml): DOMDocument
    {
        $previous = libxml_use_internal_errors(true);

        try {
            $document = new DOMDocument;

            if (! $document->loadXML($xml, LIBXML_NONET | LIBXML_NOBLANKS)) {
                throw ValidationException::withMessages([
                    'file' => 'ساختار فایل اکسل معتبر نیست.',
                ]);
            }

            return $document;
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }

    /**
     * @param  list<string>  $warnings
     */
    private function emptyFileMessage(array $warnings): string
    {
        $message = 'هیچ ردیف معتبری با «کد محصول» و «نام» در فایل پیدا نشد.';

        if ($warnings !== []) {
            $message .= ' '.$warnings[0];
        }

        return $message;
    }
}
