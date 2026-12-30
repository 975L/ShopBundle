<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ShopBundle\Twig\Extension;

use c975L\ShopBundle\Entity\Product;
use c975L\ShopBundle\Entity\ProductCategory;
use c975L\ShopBundle\Repository\ProductRepository;
use c975L\ShopBundle\Service\ProductRecommendationServiceInterface;
use c975L\ShopBundle\Service\ShopBlockCacheInvalidator;
use c975L\ShopBundle\Service\ShopTranslator;
use c975L\UiBundle\Entity\Block;
use c975L\UiBundle\Service\BlockCacheTagResolver;
use c975L\UiBundle\Twig\OwnedBlocksExtension;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\Cache\TagAwareCacheInterface;
use Symfony\Contracts\Service\ResetInterface;
use Twig\Attribute\AsTwigFunction;

use function Symfony\Component\Clock\now;

// Resolves block template data at render time, as a Block stores only what to show, never products, so it cannot go stale
class ShopBlockExtension implements ResetInterface
{
    // The two product sheet routes a slugless block reads its product from, preview included so hidden products can be composed
    private const array PRODUCT_ROUTES = ['product_display', 'product_preview'];

    /** @var ?list<Product> */
    private ?array $products = null;

    /** @var ?list<ProductCategory> */
    private ?array $categories = null;

    /** @var array<string, ?Product> */
    private array $bySlug = [];

    public function __construct(
        private readonly ProductRepository $productRepository,
        private readonly ProductRecommendationServiceInterface $recommendationService,
        private readonly RequestStack $requestStack,
        private readonly ShopTranslator $shopTranslator,
        private readonly TagAwareCacheInterface $cache,
    ) {
    }

    // Lays the current language over block data for this render only, used by every accessor (see ShopTranslator::apply)
    /**
     * @template T of Product|ProductCategory
     *
     * @param list<T> $rows
     *
     * @return list<T>
     */
    private function translated(array $rows): array
    {
        $this->shopTranslator->apply($rows);

        return $rows;
    }

    // Null category means the whole shop; shuffling precedes the maximum, so random blocks draw from the whole catalog and skip caching
    /** @return list<Product> */
    #[AsTwigFunction('shop_block_products')]
    public function getProducts(?string $categorySlug = null, ?int $max = null, bool $random = false): array
    {
        $wholeShop = null === $categorySlug || '' === $categorySlug;

        // A few cards of the whole shop: only those are read, unless the catalogue already is
        if ($wholeShop && null !== $max && 0 < $max && null === $this->products) {
            return $this->translated($random ? $this->productRepository->findRandomProducts($max) : $this->productRepository->findPageSorted(null, 0, $max));
        }

        $products = $wholeShop ? $this->loadProducts() : $this->productRepository->findByCategorySlug($categorySlug);

        if ($random) {
            shuffle($products);
        }

        return $this->translated(null !== $max ? \array_slice($products, 0, $max) : $products);
    }

    // Products with at least one gift card item (Product::isGiftCard()), filtered from the catalogue already read by findAllSorted()
    /** @return list<Product> */
    #[AsTwigFunction('shop_block_gift_cards')]
    public function getGiftCards(?int $max = null): array
    {
        $giftCards = array_values(array_filter($this->loadProducts(), static fn (Product $product): bool => $product->isGiftCard()));

        return $this->translated(null !== $max ? \array_slice($giftCards, 0, $max) : $giftCards);
    }

    /**
     * @return list<ProductCategory>
     */
    #[AsTwigFunction('shop_block_categories')]
    public function getCategories(?int $max = null): array
    {
        $categories = $this->loadCategories();

        return $this->translated(null !== $max ? \array_slice($categories, 0, $max) : $categories);
    }

    // Empty slug shows the sheet's own product from the request, else nothing; a deleted or renamed slug also renders nothing
    #[AsTwigFunction('shop_block_product')]
    public function getProduct(?string $slug = null): ?Product
    {
        $named = null !== $slug && '' !== $slug;
        $slug = $named ? $slug : $this->currentSlug();

        if (null === $slug) {
            return null;
        }

        // A named hidden or trashed product renders nothing, unlike the sheet's own, read in any state for previews; the key records which reading
        $key = ($named ? 'published:' : 'any:') . $slug;

        $product = $this->bySlug[$key] ??= $named
            ? $this->productRepository->findOneVisibleBySlug($slug)
            : $this->productRepository->findOneBySlug($slug);

        if (null !== $product) {
            $this->translated([$product]);
            $this->shopTranslator->apply($product->getItems());
        }

        return $product;
    }

    // The affinity already computed by c975l:shop:affinity:calculate, read through the same service the product sheet uses.
    /** @return list<Product> */
    #[AsTwigFunction('shop_block_recommendations')]
    public function getRecommendations(?string $slug = null, int $max = 4): array
    {
        $product = $this->getProduct($slug);

        return null !== $product ? $this->translated($this->recommendationService->getSimilarProducts($product, $max)) : [];
    }

    // The language being read laid over rows a cached fragment draws, on its miss alone - a product's items, which the controller no longer translates up front
    /**
     * @template T of object
     *
     * @param iterable<T> $rows
     *
     * @return list<T>
     */
    #[AsTwigFunction('shop_translate')]
    public function translate(iterable $rows): array
    {
        $rows = array_values(\is_array($rows) ? $rows : iterator_to_array($rows));
        $this->shopTranslator->apply($rows);

        return $rows;
    }

    // The products shown under a sheet, what the editor picked or the affinities computed - called from inside the sheet's cached fragment, so a hit scores nothing
    /** @return list<Product> */
    #[AsTwigFunction('shop_similar_products')]
    public function getSimilarProducts(Product $product, int $max = 4): array
    {
        return $this->translated($this->recommendationService->getSimilarProducts($product, $max));
    }

    // Sheet share image and block kinds cached as plain values, emptied with products, the sheet's blocks and each block, container slots included
    /** @return array{ogImage: ?string, ogImageAlt: ?string, sheetKinds: list<string>} */
    #[AsTwigFunction('shop_product_sheet_data')]
    public function getSheetData(Product $product): array
    {
        return $this->cache->get('shop_product_sheet_' . $product->getId(), function (ItemInterface $item) use ($product): array {
            $blockTags = [];
            foreach ($product->getBlocks() as $block) {
                $blockTags[] = 'block_' . $block->getId();
            }
            $item->tag([ShopBlockCacheInvalidator::CACHE_TAG_PRODUCTS, OwnedBlocksExtension::ownerTag($product), ...$blockTags]);
            $media = $product->getMedias()->first() ?: null;

            // A block appearing or going changes the kinds without an edit, so the entry expires at the next such moment
            $nextSwitch = null;
            $sheetKinds = $this->getSheetKinds($product->getBlocks(), $nextSwitch);
            if (null !== $nextSwitch) {
                $item->expiresAt($nextSwitch);
            }

            return [
                'ogImage' => $media?->getName(),
                'ogImageAlt' => $media?->getAlt(),
                'sheetKinds' => $sheetKinds,
            ];
        });
    }

    // Kinds visitors see now, two container levels deep, so hardcoded sections step aside; $nextSwitch gets the next appearance or removal time
    /**
     * @param iterable<Block> $blocks
     *
     * @return list<string>
     */
    #[AsTwigFunction('shop_block_sheet_kinds')]
    public function getSheetKinds(iterable $blocks, ?\DateTimeImmutable &$nextSwitch = null): array
    {
        $kinds = [];
        $this->collectShownKinds($blocks, now(), 2, $kinds, $nextSwitch);

        return array_values(array_unique($kinds));
    }

    // The kinds of the blocks shown at this moment and, down to $depth levels, of their slots - a slot of a block not shown is not shown either
    /**
     * @param iterable<Block> $blocks
     * @param list<string>    $kinds
     */
    private function collectShownKinds(iterable $blocks, \DateTimeImmutable $now, int $depth, array &$kinds, ?\DateTimeImmutable &$nextSwitch): void
    {
        foreach ($blocks as $block) {
            $nextSwitch = BlockCacheTagResolver::earliest($nextSwitch, $block->nextSwitchAfter($now));
            if (!$block->isShownAt($now)) {
                continue;
            }

            $kinds[] = (string) $block->getKind();
            if ($depth > 0) {
                $this->collectShownKinds($block->getSlots(), $now, $depth - 1, $kinds, $nextSwitch);
            }
        }
    }

    // The sheet's own product, and only there: a block left without a slug on a page that is not a product sheet has no product to show
    private function currentSlug(): ?string
    {
        $request = $this->requestStack->getCurrentRequest();

        if (null === $request || !\in_array($request->attributes->get('_route'), self::PRODUCT_ROUTES, true)) {
            return null;
        }

        $slug = $request->attributes->get('slug');

        return \is_string($slug) && '' !== $slug ? $slug : null;
    }

    // The whole sorted catalog is read once per request, every block then slicing it in PHP: a page composed of several product blocks would otherwise issue the same query once per block
    /** @return list<Product> */
    private function loadProducts(): array
    {
        return $this->products ??= $this->productRepository->findAllSorted();
    }

    /** @return list<ProductCategory> */
    private function loadCategories(): array
    {
        return $this->categories ??= $this->productRepository->findListedCategories();
    }

    // The lists only ever describe the request being rendered - dropped between two of them so a worker runtime (FrankenPHP, RoadRunner...) doesn't serve the next one the catalog of the previous
    public function reset(): void
    {
        $this->products = null;
        $this->categories = null;
        $this->bySlug = [];
    }
}
