<?php

namespace Tests\Unit;

use App\Services\ProductNameParser;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ProductNameParserTest extends TestCase
{
    public function test_it_splits_a_supplier_name_into_category_size_and_product(): void
    {
        $parsed = (new ProductNameParser)->parse('کاترمر', 'کاترمررنگ100میل ان1');

        $this->assertSame('رنگ مو', $parsed['category']);
        $this->assertSame('100 میل', $parsed['subcategory']);
        $this->assertSame('ان1', $parsed['product']);
    }

    public function test_it_normalizes_liter_sizes(): void
    {
        $parsed = (new ProductNameParser)->parse('کاترمر', 'کاترمراکسیدان 4لیتری نمره2');

        $this->assertSame('اکسیدان', $parsed['category']);
        $this->assertSame('4 لیتری', $parsed['subcategory']);
        $this->assertSame('نمره2', $parsed['product']);
    }

    public function test_it_applies_category_aliases(): void
    {
        $parsed = (new ProductNameParser)->parse('کاترمر', 'کاترمروارسیون15میل بنفش');

        $this->assertSame('واریاسیون', $parsed['category']);
        $this->assertSame('15 میل', $parsed['subcategory']);
        $this->assertSame('بنفش', $parsed['product']);
    }

    public function test_it_normalizes_persian_digits_and_arabic_characters(): void
    {
        $parsed = (new ProductNameParser)->parse('کاترمر', 'كاترمررنگ ۱۰۰ميل ان۱');

        $this->assertSame('رنگ مو', $parsed['category']);
        $this->assertSame('100 میل', $parsed['subcategory']);
        $this->assertSame('ان1', $parsed['product']);
    }

    public function test_it_uses_the_product_family_as_the_category_when_there_is_no_size(): void
    {
        $parsed = (new ProductNameParser)->parse('کاترمر', 'کاترمر ماسک موی');

        $this->assertSame('ماسک مو', $parsed['category']);
        $this->assertSame('', $parsed['subcategory']);
        $this->assertSame('ماسک موی', $parsed['product']);
    }

    public function test_it_keeps_variant_details_in_the_product_name(): void
    {
        $parsed = (new ProductNameParser)->parse('بتیس', 'بتیس فوم گریفروت(چرب و مختلط) 150 میل');

        $this->assertSame('فوم', $parsed['category']);
        $this->assertSame('150 میل', $parsed['subcategory']);
        $this->assertSame('گریفروت (چرب و مختلط)', $parsed['product']);
    }

    /**
     * @return array<string, array{0: string, 1: string, 2: string, 3: string}>
     */
    public static function betisNames(): array
    {
        return [
            'tester' => [
                'بتیس تستر کرم مرطوب کننده 50% پوست خشک1000 میل',
                'تستر',
                '1000 میل',
                'کرم مرطوب کننده 50% پوست خشک',
            ],
            'anti perspirant' => [
                'بتیس ضد تعریق بانوان',
                'ضد تعریق',
                '',
                'بانوان',
            ],
            'anti spot' => [
                'بتیس ضد لک روشن',
                'ضد لک',
                '',
                'روشن',
            ],
            'sunscreen with separator' => [
                'بتیس ضد آفتاب-رنگی',
                'ضد آفتاب',
                '',
                'رنگی',
            ],
            'shower gel' => [
                'بتیس ژل شستشو کلاژن صدف (نرمال تا خشک)400میل',
                'ژل شستشو',
                '400 میل',
                'کلاژن صدف (نرمال تا خشک)',
            ],
            'sunscreen' => [
                'بتیس ضد افتاب رنگی spf50 بژ طبیعی',
                'ضد آفتاب',
                '',
                'رنگی spf50 بژ طبیعی',
            ],
            'cream' => [
                'بتیس کرم ترک پا',
                'کرم',
                '',
                'ترک پا',
            ],
            'shampoo' => [
                'بتیس شامپو 4لیتری',
                'شامپو',
                '4 لیتری',
                'شامپو',
            ],
            'glued shampoo number' => [
                'بتیس شامپو740 فری سولفات',
                'شامپو',
                '',
                '740 فری سولفات',
            ],
            'glued oxidant number' => [
                'بتیس اکسیدان750گیاهی',
                'اکسیدان',
                '',
                '750 گیاهی',
            ],
            'glued bleach powder' => [
                'بتیس پودردکلره اکوا بلو',
                'پودر دکلره',
                '',
                'اکوا بلو',
            ],
            'glued anti dandruff shampoo' => [
                'بتیس شامپوضدزردی',
                'شامپو',
                '',
                'ضد زردی',
            ],
        ];
    }

    #[DataProvider('betisNames')]
    public function test_it_builds_stable_categories_for_betis_names(
        string $name,
        string $category,
        string $subcategory,
        string $product,
    ): void {
        $parsed = (new ProductNameParser)->parse('بتیس', $name);

        $this->assertSame($category, $parsed['category']);
        $this->assertSame($subcategory, $parsed['subcategory']);
        $this->assertSame($product, $parsed['product']);
    }
}
