<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ShopBundle\Service;

use c975L\ShopBundle\Repository\ProductRepository;
use c975L\UiBundle\Contract\BlockCacheTagProviderInterface;
use c975L\UiBundle\Entity\Block;
use Symfony\Contracts\Service\ResetInterface;

// Kinds resolve content live at render (ShopBlockExtension), so entries carry the catalog tag ShopCacheInvalidationListener drops on changes
class ShopBlockCacheTagProvider implements BlockCacheTagProviderInterface, ResetInterface
{
    // Kinds showing one or several products share one catalog tag, since a per-product tag would have to be dropped wholesale on a rename anyway
    private const array PRODUCT_KINDS = [
        'shop_products',
        'shop_product',
        'shop_product_button',
        'shop_product_items',
        'shop_product_slider',
        'shop_recommendations',
        // The visuals a card is bought on are products too, and their amounts are items: a card added to the catalogue or an amount withdrawn is the very change this tag is dropped on
        'shop_gift_cards',
    ];

    // Kinds filtering on "availableAt < now", so future products appear without a save; c975l:shop:releases:refresh drops single-product caches
    private const array SCHEDULED_KINDS = [
        'shop_products',
        'shop_gift_cards',
        'shop_recommendations',
    ];

    // Read at most once per request: a page carrying three products blocks asks the same question three times on a cold cache, and the answer cannot change inside one render
    private ?bool $scheduled = null;

    public function __construct(private readonly ProductRepository $productRepository)
    {
    }

    public function getCacheTagResolvers(): array
    {
        $resolvers = ['shop_categories' => static fn (Block $block): array => [ShopBlockCacheInvalidator::CACHE_TAG_CATEGORIES]];

        foreach (self::PRODUCT_KINDS as $kind) {
            $scheduled = in_array($kind, self::SCHEDULED_KINDS, true);
            $resolvers[$kind] = fn (Block $block): ?array => $this->resolveProducts($block, $scheduled);
        }

        return $resolvers;
    }

    // Reset between requests, as worker runtimes keep the service alive and a released product would stay "scheduled" for the process lifetime
    public function reset(): void
    {
        $this->scheduled = null;
    }

    // Null (render live) for random listings and for date-driven ones awaiting a product, since entries never expire and no event fires on that day
    /**
     * @return string[]|null
     */
    private function resolveProducts(Block $block, bool $scheduled = false): ?array
    {
        if (true === ($block->getData()['random'] ?? false)) {
            return null;
        }

        if ($scheduled && ($this->scheduled ??= $this->productRepository->hasScheduled())) {
            return null;
        }

        return [ShopBlockCacheInvalidator::CACHE_TAG_PRODUCTS];
    }
}
