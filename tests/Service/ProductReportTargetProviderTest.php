<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ShopBundle\Tests\Service;

use c975L\ConfigBundle\Service\LocalizedUrlGenerator;
use c975L\ConfigBundle\Service\SiteLocales;
use c975L\ShopBundle\Entity\Product;
use c975L\ShopBundle\Repository\ProductRepository;
use c975L\ShopBundle\Service\ProductReportTargetProvider;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

// The product sheets offered to visitors' reports, closed by default and resolved by the rule the wishlist goes by
class ProductReportTargetProviderTest extends TestCase
{
    public function testItOffersTheProductsClosedByDefault(): void
    {
        $provider = $this->provider([]);

        $this->assertSame(['shop_product'], array_keys($provider->getReportTypes()));
        $this->assertFalse($provider->isReportedByDefault('shop_product'));
    }

    public function testAVisibleProductResolvesToItsSheet(): void
    {
        $target = $this->provider([new Product()->setTitle(' Poster ')->setSlug('poster')])->resolveReportTarget('shop_product', '12');

        $this->assertNotNull($target);
        $this->assertSame('Poster', $target->label);
        $this->assertSame('/product_display/poster', $target->url);
        $this->assertNull($target->where);
    }

    public function testAProductTheVisitorMayNotSeeResolvesToNothing(): void
    {
        $this->assertNull($this->provider([])->resolveReportTarget('shop_product', '12'));
    }

    /** @return iterable<string, array{string, string, int}> */
    public static function refusedProvider(): iterable
    {
        yield 'another type' => ['book', '12', 0];
        yield 'a step' => ['shop_product', '12', 1];
        yield 'a slug' => ['shop_product', 'poster', 0];
        yield 'zero' => ['shop_product', '0', 0];
    }

    #[DataProvider('refusedProvider')]
    public function testWhatTheSheetCannotBeResolvesToNothing(string $type, string $key, int $step): void
    {
        $this->assertNull($this->provider([new Product()->setTitle('Poster')->setSlug('poster')])->resolveReportTarget($type, $key, $step));
    }

    /** @param list<Product> $products */
    private function provider(array $products): ProductReportTargetProvider
    {
        $repository = $this->createStub(ProductRepository::class);
        $repository->method('findAvailableByIds')->willReturn($products);

        $urlGenerator = $this->createStub(UrlGeneratorInterface::class);
        $urlGenerator->method('generate')->willReturnCallback(
            static fn (string $route, array $parameters = []): string => '/' . $route . (isset($parameters['slug']) ? '/' . $parameters['slug'] : '')
        );

        return new ProductReportTargetProvider($repository, new LocalizedUrlGenerator($urlGenerator, new SiteLocales(['fr'], 'fr'), new RequestStack()));
    }
}
