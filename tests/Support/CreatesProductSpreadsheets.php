<?php

namespace Tests\Support;

use ZipArchive;

trait CreatesProductSpreadsheets
{
    /**
     * @param  list<array{0: string, 1: string}>  $rows
     * @param  list<string>  $headers
     */
    protected function createProductSpreadsheet(
        array $rows,
        array $headers = ['کد محصول', 'نام'],
    ): string {
        $path = tempnam(sys_get_temp_dir(), 'atman-xlsx-');

        if ($path === false) {
            $this->fail('Unable to create a temporary spreadsheet.');
        }

        $zip = new ZipArchive;

        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            $this->fail('Unable to open the temporary spreadsheet.');
        }

        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
  <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
  <Default Extension="xml" ContentType="application/xml"/>
  <Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>
  <Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>
</Types>');

        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>
</Relationships>');

        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
  <sheets><sheet name="Products" sheetId="1" r:id="rId1"/></sheets>
</workbook>');

        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>
</Relationships>');

        $sheetRows = '';
        $rowNumber = 1;

        foreach (array_merge([$headers], $rows) as $row) {
            $cells = '';

            foreach (['A', 'B'] as $index => $column) {
                $value = $row[$index] ?? '';

                if ($value === '') {
                    continue;
                }

                $cells .= '<c r="'.$column.$rowNumber.'" t="inlineStr"><is><t xml:space="preserve">'
                    .htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8')
                    .'</t></is></c>';
            }

            $sheetRows .= '<row r="'.$rowNumber.'">'.$cells.'</row>';
            $rowNumber++;
        }

        $zip->addFromString('xl/worksheets/sheet1.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
  <sheetData>'.$sheetRows.'</sheetData>
</worksheet>');

        $zip->close();

        return $path;
    }
}
