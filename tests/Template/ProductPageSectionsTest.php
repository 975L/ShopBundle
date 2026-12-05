<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ShopBundle\Tests\Template;

use PHPUnit\Framework\TestCase;

// The slots where the sections other bundles add to a product are drawn (see UiBundle's PageSectionRuntime). Nothing renders here, so the calls are read where they are written
class ProductPageSectionsTest extends TestCase
{
    // After the description, after the reviews, then the closing call taking what no slot took, in that order
    public function testTheSheetNamesItsSlotsThenClosesThem(): void
    {
        $sheet = $this->sheet();
        $description = strpos($sheet, "ui_page_sections('shop_product', product, 'description')");
        $reviews = strpos($sheet, "ui_page_sections('shop_product', product, 'reviews')");
        $closing = strpos($sheet, "ui_page_sections('shop_product', product) }}");

        $this->assertNotFalse($description);
        $this->assertNotFalse($reviews);
        $this->assertNotFalse($closing);
        $this->assertLessThan($reviews, $description);
        $this->assertLessThan($closing, $reviews);
        $this->assertGreaterThan(strpos($sheet, 'shop_similar_products(product)'), $closing);
    }

    // Outside every cached fragment: a provider's section may print what belongs to one visitor, and its own cacheable flag is for pages caching sections one by one
    public function testNoSlotSitsInsideACachedFragment(): void
    {
        $sheet = $this->sheet();
        $offset = 0;
        while (false !== ($call = strpos($sheet, 'ui_page_sections(', $offset))) {
            $before = substr($sheet, 0, $call);
            $this->assertSame(substr_count($before, '{% cache '), substr_count($before, '{% endcache %}'));
            $offset = $call + 1;
        }
    }

    private function sheet(): string
    {
        return (string) file_get_contents(\dirname(__DIR__, 2) . '/templates/product/display.html.twig');
    }
}
