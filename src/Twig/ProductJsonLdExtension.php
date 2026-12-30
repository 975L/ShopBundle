<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ShopBundle\Twig;

use c975L\ShopBundle\Entity\Product;
use c975L\ShopBundle\Entity\ProductCategory;
use c975L\ShopBundle\Service\ProductSnippetBuilder;
use c975L\ShopBundle\Service\ShopBreadcrumbBuilder;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Twig\Attribute\AsTwigFunction;

// A Twig function rather than a template, so sites overriding product/display.html.twig keep structured data by calling it
class ProductJsonLdExtension
{
    public function __construct(
        private readonly ProductSnippetBuilder $snippetBuilder,
        private readonly ShopBreadcrumbBuilder $breadcrumbBuilder,
        private readonly UrlGeneratorInterface $urlGenerator,
    ) {
    }

    // Returns the <script type="application/ld+json"> payload for a product's sheet, empty when there is nothing to publish
    #[AsTwigFunction('product_json_ld', isSafe: ['html'])]
    public function productJsonLd(Product $product, ?string $imageUrl = null, ?string $url = null, bool $withRating = false): string
    {
        return $this->snippetBuilder->buildJson($this->snippetBuilder->buildProduct($product, $imageUrl, $url, $withRating));
    }

    // Returns a listing's JSON-LD script, empty without cards; $offset is the count already listed on earlier pages
    /** @param iterable<Product> $products the products the page shows, in the order it shows them */
    #[AsTwigFunction('shop_products_json_ld', isSafe: ['html'])]
    public function productsJsonLd(iterable $products, int $offset = 0): string
    {
        $listed = [];

        foreach ($products as $product) {
            $listed[] = [
                'name' => trim((string) $product->getTitle()),
                'url' => $this->urlGenerator->generate('product_display', ['slug' => $product->getSlug()], UrlGeneratorInterface::ABSOLUTE_URL),
            ];
        }

        return $this->snippetBuilder->buildJson($this->snippetBuilder->buildItemList($listed, $offset));
    }

    // Returns the levels leading to a shop page, which the nav above it prints - the same ones the breadcrumb's own structured data is built from, so the two never disagree
    #[AsTwigFunction('shop_breadcrumb')]
    public function breadcrumb(Product | ProductCategory $subject): array
    {
        return $subject instanceof Product ? $this->breadcrumbBuilder->forProduct($subject) : $this->breadcrumbBuilder->forCategory($subject);
    }

    // Returns the trail's JSON-LD script in its own tag, so search engines read two separate nodes and product_json_ld() is unchanged
    #[AsTwigFunction('shop_breadcrumb_json_ld', isSafe: ['html'])]
    public function breadcrumbJsonLd(Product | ProductCategory $subject): string
    {
        return $this->snippetBuilder->buildJson($this->snippetBuilder->buildBreadcrumb($this->breadcrumb($subject)));
    }
}
