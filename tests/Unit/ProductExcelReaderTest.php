<?php

namespace Tests\Unit;

use App\Services\ProductExcelReader;
use App\Services\ProductNameParser;
use Illuminate\Validation\ValidationException;
use Tests\Support\CreatesProductSpreadsheets;
use Tests\TestCase;

class ProductExcelReaderTest extends TestCase
{
    use CreatesProductSpreadsheets;

    public function test_it_reads_headers_and_product_rows(): void
    {
        $path = $this->createProductSpreadsheet([
            ['5900001', 'کاترمررنگ100میل ان1'],
            ['5900002', 'کاترمررنگ100میل ان2'],
        ]);

        try {
            $result = (new ProductExcelReader(new ProductNameParser))->read($path);
        } finally {
            @unlink($path);
        }

        $this->assertCount(2, $result['rows']);
        $this->assertSame('5900001', $result['rows'][0]['code']);
        $this->assertSame('کاترمررنگ100میل ان1', $result['rows'][0]['name']);
        $this->assertSame([], $result['warnings']);
    }

    public function test_it_keeps_the_last_duplicate_code_and_warns(): void
    {
        $path = $this->createProductSpreadsheet([
            ['5900001', 'محصول اول'],
            ['5900001', 'محصول آخر'],
        ]);

        try {
            $result = (new ProductExcelReader(new ProductNameParser))->read($path);
        } finally {
            @unlink($path);
        }

        $this->assertCount(1, $result['rows']);
        $this->assertSame('محصول آخر', $result['rows'][0]['name']);
        $this->assertStringContainsString('تکراری', $result['warnings'][0]);
    }

    public function test_it_warns_about_rows_with_a_missing_code(): void
    {
        $path = $this->createProductSpreadsheet([
            ['', 'محصول بدون کد'],
            ['5900002', 'محصول سالم'],
        ]);

        try {
            $result = (new ProductExcelReader(new ProductNameParser))->read($path);
        } finally {
            @unlink($path);
        }

        $this->assertCount(1, $result['rows']);
        $this->assertStringContainsString('ردیف 2', $result['warnings'][0]);
    }

    public function test_it_falls_back_to_columns_a_and_b_without_headers(): void
    {
        $path = $this->createProductSpreadsheet([
            ['5900001', 'کاترمررنگ100میل ان1'],
        ], ['', '']);

        try {
            $result = (new ProductExcelReader(new ProductNameParser))->read($path);
        } finally {
            @unlink($path);
        }

        $this->assertCount(1, $result['rows']);
        $this->assertSame('5900001', $result['rows'][0]['code']);
    }

    public function test_it_rejects_a_file_that_is_not_an_excel_archive(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'atman-invalid-');

        if ($path === false) {
            $this->fail('Unable to create a temporary file.');
        }

        file_put_contents($path, 'not an excel file');

        try {
            (new ProductExcelReader(new ProductNameParser))->read($path);
            $this->fail('A ValidationException was not thrown.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('file', $exception->errors());
        } finally {
            @unlink($path);
        }
    }
}
