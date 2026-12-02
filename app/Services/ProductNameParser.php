<?php

namespace App\Services;

class ProductNameParser
{
    private const MAX_LENGTH = 120;

    private const SIZE_PATTERN = '/(\d+(?:[.,]\d+)?)\s*(میلی\s*لیتر|میلی|میل|لیتر[ی]*|کیلو(?:گرم)?[ی]*|گرم[ی]*|سی\s*سی|عدد)/u';

    /**
     * Split a supplier product name into its category, size, and product parts.
     *
     * The category is the product family at the beginning of the name (for
     * example "فوم" or "ضد آفتاب"), while shades and skin types stay in the
     * product name instead of creating a new category for every variant.
     *
     * @return array{category: string, subcategory: string, product: string}
     */
    public function parse(string $brandName, string $fullName): array
    {
        $name = $this->normalize($fullName);
        $name = $this->stripBrand($name, $this->normalize($brandName));
        $name = $this->splitGluedNumber($name);

        $subcategory = '';

        if (preg_match(self::SIZE_PATTERN, $name, $matches, PREG_OFFSET_CAPTURE) === 1) {
            $offset = $matches[0][1];
            $length = strlen($matches[0][0]);

            $name = $this->normalize(substr($name, 0, $offset).' '.substr($name, $offset + $length));
            $subcategory = $this->sizeLabel($matches[1][0], $matches[2][0]);
        }

        $name = $this->tidy($name);

        [$category, $product] = $this->splitCategory($name);
        $category = $this->applyAlias($this->trimSeparators($category));

        if ($category === '') {
            $category = 'عمومی';
        }

        $product = $this->tidy($product);

        if ($product === '') {
            $product = $name !== '' ? $name : $category;
        }

        return [
            'category' => mb_substr($category, 0, self::MAX_LENGTH),
            'subcategory' => mb_substr($subcategory, 0, self::MAX_LENGTH),
            'product' => mb_substr($product, 0, self::MAX_LENGTH),
        ];
    }

    /**
     * Normalize Persian/Arabic characters, digits, and whitespace.
     */
    public function normalize(string $value): string
    {
        $value = str_replace(
            ["\u{064A}", "\u{0643}", "\u{200C}", "\u{200E}", "\u{200F}", "\u{00A0}"],
            ['ی', 'ک', ' ', '', '', ' '],
            $value
        );

        $value = strtr($value, [
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        ]);

        $value = str_replace(
            ['ضد افتاب', 'ضدافتاب', 'ضدتعریق', 'ضد تعرق', 'کرمپودر', 'پودردکلره', 'شامپوضدزردی'],
            ['ضد آفتاب', 'ضد آفتاب', 'ضد تعریق', 'ضد تعریق', 'کرم پودر', 'پودر دکلره', 'شامپو ضد زردی'],
            $value
        );

        $value = preg_replace('/\s+/u', ' ', $value) ?? $value;

        return trim($value);
    }

    private function stripBrand(string $name, string $brand): string
    {
        if ($brand === '') {
            return $name;
        }

        if (mb_stripos($name, $brand) === 0) {
            return $this->trimSeparators($this->normalize(mb_substr($name, mb_strlen($brand))));
        }

        $pattern = '/(?<![\p{L}\p{N}])'.preg_quote($brand, '/').'(?![\p{L}\p{N}])/iu';
        $stripped = preg_replace($pattern, ' ', $name, 1, $count);

        return $this->trimSeparators($this->normalize($count > 0 ? (string) $stripped : $name));
    }

    /**
     * Separate a product family from a number glued to it, e.g. "شامپو740".
     */
    private function splitGluedNumber(string $name): string
    {
        /** @var array<string, string> $prefixes */
        $prefixes = (array) config('catalogue.import.category_prefixes', []);
        $phrases = array_map(
            fn (mixed $phrase): string => $this->normalize((string) $phrase),
            array_keys($prefixes)
        );
        $phrases = array_values(array_filter($phrases, static fn (string $phrase): bool => $phrase !== ''));

        usort($phrases, static fn (string $a, string $b): int => mb_strlen($b) <=> mb_strlen($a));

        foreach ($phrases as $phrase) {
            if (mb_stripos($name, $phrase) !== 0) {
                continue;
            }

            $rest = mb_substr($name, mb_strlen($phrase));

            if ($rest !== '' && preg_match('/^[0-9A-Za-z]/u', $rest) === 1) {
                return $phrase.' '.$rest;
            }
        }

        return $name;
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function splitCategory(string $name): array
    {
        /** @var array<string, string> $prefixes */
        $prefixes = (array) config('catalogue.import.category_prefixes', []);
        $matches = [];

        foreach ($prefixes as $phrase => $category) {
            $phrase = $this->normalize((string) $phrase);

            if ($phrase === '') {
                continue;
            }

            $matches[] = [
                'phrase' => $phrase,
                'category' => $this->normalize((string) $category),
            ];
        }

        usort(
            $matches,
            static fn (array $a, array $b): int => mb_strlen($b['phrase']) <=> mb_strlen($a['phrase'])
        );

        foreach ($matches as $match) {
            $pattern = '/^'.preg_quote($match['phrase'], '/').'(?=$|[\s(\[\-–—\/|,،;؛:：])/iu';

            if (preg_match($pattern, $name) !== 1) {
                continue;
            }

            $product = $this->trimSeparators(mb_substr($name, mb_strlen($match['phrase'])));
            $product = preg_replace('/^و\s+/u', '', $product) ?? $product;
            $category = $match['category'] !== '' ? $match['category'] : $match['phrase'];

            return [$category, $product];
        }

        $parts = preg_split('/\s+/u', $name, 2) ?: [];

        return [
            $this->trimSeparators($parts[0] ?? ''),
            $this->trimSeparators($parts[1] ?? ''),
        ];
    }

    private function sizeLabel(string $number, string $unit): string
    {
        $number = str_replace(',', '.', $this->normalize($number));
        $unit = $this->normalize($unit);

        $unit = match (true) {
            str_starts_with($unit, 'میلی') || str_starts_with($unit, 'میل') => 'میل',
            str_starts_with($unit, 'لیتر') => 'لیتری',
            str_starts_with($unit, 'کیلو') => 'کیلوگرم',
            str_starts_with($unit, 'گرم') => 'گرم',
            str_starts_with($unit, 'سی') => 'سی‌سی',
            default => 'عدد',
        };

        return $number.' '.$unit;
    }

    private function applyAlias(string $category): string
    {
        /** @var array<string, string> $aliases */
        $aliases = config('catalogue.import.category_aliases', []);

        return $aliases[$category] ?? $category;
    }

    private function tidy(string $value): string
    {
        $value = $this->normalize($value);

        $value = preg_replace(
            '/(?<=[\x{0600}-\x{06FF}0-9%])(?=[A-Za-z])|(?<=[A-Za-z0-9%])(?=[\x{0600}-\x{06FF}])/u',
            ' ',
            $value
        ) ?? $value;

        $value = preg_replace(
            '/(?<=[\x{0600}-\x{06FF}0-9])(?=\()|(?<=\))(?=[\x{0600}-\x{06FF}0-9])/u',
            ' ',
            $value
        ) ?? $value;

        $value = preg_replace('/\(\s+/u', '(', $value) ?? $value;
        $value = preg_replace('/\s+\)/u', ')', $value) ?? $value;
        $value = preg_replace('/\s+/u', ' ', $value) ?? $value;

        return $this->trimSeparators($value);
    }

    private function trimSeparators(string $value): string
    {
        $pattern = '/^[\s\-–—_\/|.,،;؛:：«»"\'\[\]]+|[\s\-–—_\/|.,،;؛:：«»"\'\[\]]+$/u';

        return preg_replace($pattern, '', $value) ?? trim($value);
    }
}
