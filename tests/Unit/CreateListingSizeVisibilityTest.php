<?php

declare(strict_types=1);

namespace OmniBuy\Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * Regression tests for conditional Size field visibility
 * in the Create Listing form.
 */
final class CreateListingSizeVisibilityTest extends TestCase
{
    /**
     * Test 1: Hidden fields should not be displayed.
     *
     * Ensures the CSS hidden selector overrides display:flex.
     */
    public function testHiddenListingFieldsOverrideTheFlexDisplayRule(): void
    {
        $css = file_get_contents(
            __DIR__ . '/../../public/assets/css/create-listing-details.css'
        );

        self::assertNotFalse($css);

        self::assertMatchesRegularExpression(
            '/\.listing-details__field\s*\[hidden\]\s*\{[^}]*\bdisplay\s*:\s*none\s*;/s',
            $css,
            'Hidden Size and Subcategory fields must not be visible due to display:flex.'
        );
    }

    /**
     * Test 2: Clothing should enable the Size field.
     *
     * Checks the form markup and JavaScript responsible
     * for showing and enabling Size when Clothing is selected.
     */
    public function testClothingCategoryControlsSizeVisibilityAndEditability(): void
    {
        $page = file_get_contents(
            __DIR__ . '/../../public/pages/create-listing-details.php'
        );

        self::assertNotFalse($page);

        self::assertStringContainsString(
            'id="size_field"',
            $page
        );

        
self::assertMatchesRegularExpression(
    '/<input\b(?=[^>]*\bid="size")(?=[^>]*\bname="size")[^>]*>/s',
    $page,
    'The Size input must have the correct ID and name.'
);


        self::assertStringContainsString(
            'sizeField.hidden = !isClothing;',
            $page
        );

        self::assertStringContainsString(
            'sizeInput.disabled = !isClothing;',
            $page
        );

        self::assertStringContainsString(
            "main.addEventListener('change', () => updateCategories(true));",
            $page
        );
    }
}
