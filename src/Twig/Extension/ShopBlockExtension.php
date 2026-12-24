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

// Resolves, at render time, what the block templates of this bundle display - a Block only ever stores what to show (a category slug, a maximum), never the products themselves, so a block never goes stale against the catalog. Same split as BookBundle's BookBlockExtension and GalleryBundle's GalleryBlockExtension
class ShopBlockExtension implements ResetInterface
{
    // The two routes a product sheet is served under, and the ones a block left without a slug reads its product from - the preview joins the public one so a hidden product's sheet is composed and read before it is shown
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

    // The language being read laid over whatever a block is about to show, for this render and no longer: every accessor below goes through it rather than the two loaders alone, a block naming a category querying on its own and one asking for a single product too (see ShopTranslator::apply)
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

    // A null category is the whole shop, which is what the block form's empty choice stores; shuffling happens before the maximum applies, so "4 products at random" draws from the whole catalog and a block asking for it declines its own cache entry (see ShopBlockCacheTagProvider)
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

    // The visuals a card can be bought on, the products at least one item of which is money bought in advance (see Product::isGiftCard()) - filtered off the catalogue already read for this request rather than queried again, findAllSorted() reading the items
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

    // An empty slug is what the kinds composing a product sheet store: they show the product the sheet is about, read from the request, and render nothing anywhere else. A slug pointing at a deleted or renamed product answers null the same way, its template then rendering nothing rather than half a card
    #[AsTwigFunction('shop_block_product')]
    public function getProduct(?string $slug = null): ?Product
    {
        $named = null !== $slug && '' !== $slug;
        $slug = $named ? $slug : $this->currentSlug();

        if (null === $slug) {
            return null;
        }

        // A product named by a block has to stand on its own, a hidden or a trashed one rendering nothing, where the sheet's own product is read whatever its state so a hidden product's preview shows its blocks - the key says which reading it was, both being cached under the same slug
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

    /**
     * The affinity already computed by c975l:shop:affinity:calculate, read through the same service the product sheet uses.
     *
     * @return list<Product>
     */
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

    // What a sheet reads off its medias and its blocks before drawing anything - its share image and the kinds its blocks hold (see getSheetKinds()) - kept as plain values so a hit loads neither. Emptied with the products (a media saved), with the sheet's own run of blocks (see UiBundle's OwnedBlocksCacheListener) and with each of its blocks, a slot added to or taken from a container reaching the top block's "block_{id}" (see UiBundle's BlockCacheInvalidationListener)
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

    // Every kind a visitor sees on a sheet right now, its containers' slots included, over two levels - as deep as a container of a container goes: what a hardcoded section of product/display.html.twig reads to step aside when the editor has placed the block taking it over. A hidden block or one out of its dates leaves the section in place, $nextSwitch receiving the earliest moment one of them appears or goes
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
