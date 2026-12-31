<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ShopBundle\Management;

use c975L\ConfigBundle\Management\SitemapProviderInterface;
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\ShopBundle\Service\ProductCategoryServiceInterface;
use c975L\ShopBundle\Service\ProductServiceInterface;
use c975L\ShopBundle\Service\ShopPublicUrlResolver;
use c975L\ShopBundle\Service\ShopTranslatedLocales;

// Declares shop, products and categories (public/sitemap-shop.xml) for SitemapWriter; 'title' and 'description' feed llms.txt, the shop url having none
class ShopSitemapProvider implements SitemapProviderInterface
{
    public function __construct(
        private readonly ShopPublicUrlResolver $shopPublicUrlResolver,
        private readonly ShopTranslatedLocales $shopTranslatedLocales,
        private readonly ProductServiceInterface $productService,
        private readonly ProductCategoryServiceInterface $productCategoryService,
        private readonly ConfigServiceInterface $configService,
    ) {
    }

    public function getSitemapName(): string
    {
        return 'shop';
    }

    // Nothing is declared until "site-url" is set, as sitemaps need absolute urls; each screen is listed once per language so every language gets crawled
    public function getUrls(): array
    {
        // A shop in test mode carries a noindex on every page (see layout.html.twig), and a sitemap declaring noindex urls is a Search Console error
        if ((bool) $this->configService->get('shop-test-mode')) {
            return [];
        }

        $shopUrl = $this->shopPublicUrlResolver->resolve('shop_index');
        if (null === $shopUrl) {
            return [];
        }

        // A shop with nothing on sale carries a noindex (see shop/index.html.twig), and has no product nor listed category to declare
        $products = $this->productService->findAll();
        if ([] === $products) {
            return [];
        }

        // Urls for the shop
        $urls = $this->localized([
            'lastmod' => date('Y-m-d'),
            'changefreq' => 'weekly',
            'priority' => 10,
        ], $shopUrl, $this->shopPublicUrlResolver->resolveAlternates('shop_index', [], $this->shopTranslatedLocales->forShop()));

        // Urls for products
        foreach ($products as $product) {
            $parameters = ['slug' => $product->getSlug()];
            $url = $this->shopPublicUrlResolver->resolve('product_display', $parameters);
            if (null === $url) {
                continue;
            }

            $urls = [...$urls, ...$this->localized([
                'lastmod' => date('Y-m-d', $product->getModification()->getTimestamp()),
                'changefreq' => 'weekly',
                'priority' => 8,
                'title' => (string) $product->getTitle(),
                // Passed as it is: the writer strips the markup, flattens it to a line and truncates it
                'description' => (string) $product->getDescription(),
            ], $url, $this->shopPublicUrlResolver->resolveAlternates('product_display', $parameters, $this->shopTranslatedLocales->forProduct($product)))];
        }

        // Urls for categories - the listed ones alone, an empty category having nothing to be crawled for
        foreach ($this->productCategoryService->findAllListed() as $category) {
            $parameters = ['slug' => $category->getSlug()];
            $url = $this->shopPublicUrlResolver->resolve('category_display', $parameters);
            if (null === $url) {
                continue;
            }

            $urls = [...$urls, ...$this->localized([
                'lastmod' => date('Y-m-d'),
                'changefreq' => 'weekly',
                'priority' => 7,
                // A category has a name and nothing else to say - the description is left out rather than repeated from its name
                'title' => (string) $category->getName(),
            ], $url, $this->shopPublicUrlResolver->resolveAlternates('category_display', $parameters, $this->shopTranslatedLocales->forCategory($category)))];
        }

        return $urls;
    }

    // One entry per language, each carrying the whole group, the writing language first so a single-language site's first entry stays byte for byte the same
    /**
     * @param array<string, mixed>  $url
     * @param array<string, string> $alternates
     *
     * @return list<array<string, mixed>>
     */
    private function localized(array $url, string $canonical, array $alternates): array
    {
        return array_map(
            static fn (string $loc): array => ['loc' => $loc, ...$url, 'alternates' => $alternates],
            [] === $alternates ? [$canonical] : array_values($alternates),
        );
    }
}
