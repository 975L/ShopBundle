<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ShopBundle\Management;

use c975L\ConfigBundle\Management\ArchivePath;
use c975L\ConfigBundle\Management\ImportProviderInterface;
use c975L\ShopBundle\Entity\Media;
use c975L\ShopBundle\Entity\Product;
use c975L\ShopBundle\Entity\ProductCategory;
use c975L\ShopBundle\Entity\ProductItem;
use c975L\ShopBundle\Entity\ProductItemFile;
use c975L\ShopBundle\Entity\ProductItemMedia;
use c975L\ShopBundle\Entity\ProductMedia;
use c975L\ShopBundle\Form\ProductItemMediaType;
use c975L\ShopBundle\Repository\MediaRepository;
use c975L\ShopBundle\Repository\ProductCategoryRepository;
use c975L\ShopBundle\Repository\ProductRepository;
use c975L\UiBundle\Management\BlockDataImporter;
use c975L\UiBundle\Validator\AllowedUploadExtension;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;
use Vich\UploaderBundle\FileAbstraction\ReplacingFile;

// Imports "shop_product" by slugs, never ids, keeping absent items and files customers paid for, mirroring pictures
class ProductImportProvider implements ImportProviderInterface
{
    public const string KIND = 'shop_product';

    // Upload folders under public/ and private/, the only prefix an archived name is honoured under
    private const string MEDIA_DIRECTORY = 'medias/shop/';

    private readonly Filesystem $filesystem;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ProductRepository $productRepository,
        private readonly ProductCategoryRepository $productCategoryRepository,
        private readonly MediaRepository $mediaRepository,
        private readonly BlockDataImporter $blockDataImporter,
        #[Autowire(param: 'kernel.project_dir')]
        private readonly string $projectDir,
    ) {
        $this->filesystem = new Filesystem();
    }

    public function supportsImport(string $kind): bool
    {
        return self::KIND === $kind;
    }

    public function import(array $items, ?string $filesDir = null): array
    {
        $created = 0;
        $updated = 0;
        // The products of this archive, keyed by slug: what the related-products pass below resolves against, a product naming one that is imported after it in the same batch
        $imported = [];
        // Resolved/created categories, keyed by slug - findOneBySlug() can't see a category created for a previous product of the same batch, which is only flushed at the end
        $categories = [];

        foreach ($items as $item) {
            $product = $this->productRepository->findOneBySlug($item['slug']);
            $isNew = null === $product;
            $product ??= new Product();

            $this->writeProduct($product, $item, $filesDir, $categories);

            $this->em->persist($product);
            $imported[$item['slug']] = $product;
            $isNew ? $created++ : $updated++;
        }

        // Once every product of the archive is known, a sheet naming one that comes further down the manifest resolving as well as one that comes before it
        foreach ($items as $item) {
            $this->replaceRelatedProducts($imported[$item['slug']], $item['relatedProducts'] ?? [], $imported);
        }

        $this->em->flush();

        return ['created' => $created, 'updated' => $updated];
    }

    // Everything one sheet of the archive says about its product, each collection replaced whole
    /** @param array<string, ProductCategory> $categories */
    private function writeProduct(Product $product, array $item, ?string $filesDir, array &$categories): void
    {
        $this->fillProduct($product, $item);
        $this->replaceCategories($product, $item['categories'] ?? [], $categories);
        $this->replaceBlocks($product, $item['blocks'] ?? [], $filesDir);
        $this->importMedias($product, $item['medias'] ?? [], $filesDir);
        $this->importItems($product, $item['items'] ?? [], $filesDir);

        // Written before the flush: ProductListener stamps a creation date on prePersist only when the row carries none, and what the "new" badge and the "newest first" listing are counted from is the archive's
        if (isset($item['creation'])) {
            $product->setCreation(new \DateTimeImmutable($item['creation']));
        }
    }

    private function fillProduct(Product $product, array $item): void
    {
        $product
            ->setSlug($item['slug'])
            ->setTitle($item['title'])
            ->setDescription($item['description'] ?? '')
            ->setBrand($item['brand'] ?? null)
            ->setLanguage($item['language'] ?? null)
            ->setAge($item['age'] ?? null)
            ->setPosition($item['position'] ?? null)
            ->setAvailableAt(isset($item['availableAt']) ? new \DateTimeImmutable($item['availableAt']) : null);

        $this->fillProductGiftCard($product, $item);
        $this->fillProductPublication($product, $item);
    }

    // An archive written before the card had a visual carries neither: the text stays empty and the panel stays on, which is the default a card is sold with
    private function fillProductGiftCard(Product $product, array $item): void
    {
        $product
            ->setGiftCardText($item['giftCardText'] ?? null)
            ->setGiftCardScratch($item['giftCardScratch'] ?? true);
    }

    // Applies template, then hidden, then trashed, reading old "isPublished" archives the same way
    private function fillProductPublication(Product $product, array $item): void
    {
        $product
            ->setTemplate($item['template'] ?? false)
            ->setHidden($item['hidden'] ?? !($item['isPublished'] ?? false))
            ->setIsDeleted($item['isDeleted'] ?? false);
    }

    // Replaces the whole category link set, creating unknown categories on the fly
    /** @param array<string, ProductCategory> $categories */
    private function replaceCategories(Product $product, array $categoriesData, array &$categories): void
    {
        foreach ($product->getCategories()->toArray() as $existingCategory) {
            $product->removeCategory($existingCategory);
        }

        foreach ($categoriesData as $categoryData) {
            $product->addCategory($this->resolveCategory($categoryData, $categories));
        }
    }

    // The category a slug names, read once per import and created when unknown
    /**
     * @param array{slug: string, name?: string|null} $categoryData
     * @param array<string, ProductCategory>          $categories
     */
    private function resolveCategory(array $categoryData, array &$categories): ProductCategory
    {
        $slug = $categoryData['slug'];
        if (isset($categories[$slug])) {
            return $categories[$slug];
        }

        $category = $this->productCategoryRepository->findOneBySlug($slug);
        if (null === $category) {
            // Name from the archive or slug, the category section overwriting with the real one in either order
            $category = new ProductCategory()
                ->setSlug($slug)
                ->setName($categoryData['name'] ?? $slug);
            $this->em->persist($category);
        }

        return $categories[$slug] = $category;
    }

    // Blocks have no natural key, so the collection is replaced, BlockRemovalListener removing orphans on flush
    private function replaceBlocks(Product $product, array $blocksData, ?string $filesDir): void
    {
        foreach ($product->getBlocks()->toArray() as $existingBlock) {
            $product->removeBlock($existingBlock);
        }

        foreach ($this->blockDataImporter->buildBlocks($blocksData, $filesDir) as $block) {
            $product->addBlock($block);
        }
    }

    // Product pictures mirrored by served name, absent ones dropped since admins can re-add them easily
    private function importMedias(Product $product, array $mediasData, ?string $filesDir): void
    {
        $existing = [];
        foreach ($product->getMedias() as $media) {
            $existing[(string) $media->getName()] = $media;
        }

        $kept = [];
        foreach ($mediasData as $mediaData) {
            $name = $this->archivedName($mediaData['name'] ?? null, 'public');
            $media = null !== $name && isset($existing[$name]) ? $existing[$name] : new ProductMedia();

            $this->fillMedia($media, $mediaData);
            $product->addMedia($media);
            $this->attachFile($media, $mediaData, $filesDir, 'public');
            $this->em->persist($media);

            $kept[spl_object_id($media)] = true;
        }

        foreach ($product->getMedias()->toArray() as $media) {
            if (!isset($kept[spl_object_id($media)])) {
                $product->removeMedia($media);
            }
        }
    }

    // The product's items, matched by slug - written as the archive names it, ProductItemListener giving one off its title only to an item the archive names none for
    private function importItems(Product $product, array $itemsData, ?string $filesDir): void
    {
        $existing = [];
        foreach ($product->getItems() as $item) {
            $existing[(string) $item->getSlug()] = $item;
        }

        foreach ($itemsData as $itemData) {
            $slug = $itemData['slug'] ?? null;
            $item = null !== $slug && isset($existing[$slug]) ? $existing[$slug] : new ProductItem();

            $this->fillItem($item, $itemData);
            $product->addItem($item);
            $this->importItemMedia($item, $itemData, $filesDir);
            $this->em->persist($item);

            if (isset($itemData['creation'])) {
                $item->setCreation(new \DateTimeImmutable($itemData['creation']));
            }
        }
    }

    private function fillItem(ProductItem $item, array $itemData): void
    {
        $item
            ->setTitle($itemData['title'])
            ->setSlug($itemData['slug'] ?? '')
            ->setDescription($itemData['description'] ?? '');

        $this->fillItemCatalogue($item, $itemData);
        $this->fillItemPricing($item, $itemData);
        $this->fillItemStock($item, $itemData);

        // Old archives without the column import items as on sale, and "isPublished" is read the same way
        $item->setHidden($itemData['hidden'] ?? !($itemData['isPublished'] ?? true));
    }

    // How the item is presented beside the others: what kind of thing it is, and where it sits in the list
    private function fillItemCatalogue(ProductItem $item, array $itemData): void
    {
        $item
            ->setService($itemData['service'] ?? null)
            ->setItemCondition($itemData['itemCondition'] ?? null)
            // An archive written before the column existed carries items that weigh nothing, which is what they come back as
            ->setWeight($itemData['weight'] ?? null)
            ->setGiftCardValue($itemData['giftCardValue'] ?? null)
            ->setPosition($itemData['position'] ?? null);
    }

    // What the item is sold for, and what identifies it in a catalogue feed
    private function fillItemPricing(ProductItem $item, array $itemData): void
    {
        $item
            ->setPrice((int) ($itemData['price'] ?? 0))
            ->setPriceBefore($itemData['priceBefore'] ?? null)
            ->setCurrency($itemData['currency'] ?? 'eur')
            ->setVat((float) ($itemData['vat'] ?? 0))
            ->setSku($itemData['sku'] ?? null)
            ->setGtin($itemData['gtin'] ?? null);
    }

    // Carried like the rest: an archive is a copy of a shop at a moment, stock counters included
    private function fillItemStock(ProductItem $item, array $itemData): void
    {
        $item
            ->setLimitedQuantity($itemData['limitedQuantity'] ?? null)
            ->setOrderedQuantity($itemData['orderedQuantity'] ?? null);
    }

    // Item picture and file written only when archived, so empty placeholders never erase existing ones
    private function importItemMedia(ProductItem $item, array $itemData, ?string $filesDir): void
    {
        $mediaData = $itemData['media'] ?? null;
        if (null !== $mediaData) {
            $media = $item->getMedia() ?? new ProductItemMedia();
            $this->fillMedia($media, $mediaData);
            $item->setMedia($media);
            $this->attachFile($media, $mediaData, $filesDir, 'public');
            $this->em->persist($media);
        }

        $fileData = $itemData['file'] ?? null;
        if (null === $fileData) {
            return;
        }

        $file = $item->getFile() ?? new ProductItemFile();
        $this->fillMedia($file, $fileData);
        $item->setFile($file);
        // Outside the document root, which is where the pipeline moves it too (see UiBundle's VichImageResizeListener::moveFileToPrivate)
        $this->attachFile($file, $fileData, $filesDir, $file->getPrivateDirectory());
        $this->em->persist($file);
    }

    private function fillMedia(Media $media, array $mediaData): void
    {
        $media
            ->setAlt($mediaData['alt'] ?? null)
            ->setPosition($mediaData['position'] ?? null);

        // The column is not nullable and nothing else writes it for a media whose file the archive turns out not to hold - attachFile() puts the exported date over this one as soon as there are bytes to date
        if (null === $media->getUpdatedAt()) {
            $media->setUpdatedAt(new \DateTimeImmutable());
        }
    }

    // Puts a media's file back under its archived name if named, else Vich renames it anew; the manifest path is untrusted and goes through ArchivePath
    private function attachFile(Media $media, array $mediaData, ?string $filesDir, string $root): void
    {
        if (null === $filesDir) {
            return;
        }

        $archivedPath = ArchivePath::resolve($filesDir, $mediaData['file'] ?? null);
        if (null === $archivedPath || ('public' === $root && !$this->isPicture($archivedPath))) {
            return;
        }

        // A name refused or taken leaves the naming to UiMediaNamer, which keeps to AllowedUploadExtension whatever the archived file is called
        $name = $this->archivedName($mediaData['name'] ?? null, $root);
        if (null === $name || !$this->isNameFree($name, $media)) {
            $media->setFile(new ReplacingFile($archivedPath, true, false, false));

            return;
        }

        $target = $this->projectDir . '/' . $root . '/' . $name;
        $this->filesystem->copy($archivedPath, $target, true);

        // Written by hand for the very reason the name was kept: nothing went through the upload pipeline, which is what sets the two columns of a media it stores
        $media
            ->setName($name)
            ->setSize(filesize($target) ?: null)
            ->setUpdatedAt(isset($mediaData['updatedAt']) ? new \DateTimeImmutable($mediaData['updatedAt']) : new \DateTimeImmutable());
    }

    // Writes the archived name as is unless another media holds it, the column being unique site-wide, then Vich names the file instead of failing the import
    private function isNameFree(string $name, Media $media): bool
    {
        if ($name === $media->getName()) {
            return true;
        }

        return null === $this->mediaRepository->findOneBy(['name' => $name]);
    }

    // Accepts only a plain relative name under this bundle's media directory, null otherwise, so an archive can write nowhere else
    private function archivedName(?string $name, string $root): ?string
    {
        if (null === $name || !str_starts_with($name, self::MEDIA_DIRECTORY) || str_contains($name, "\0") || \in_array('..', explode('/', $name), true)) {
            return null;
        }

        return $this->hasAllowedExtension($name, $root) ? $name : null;
    }

    // Under public/ only AllowedUploadExtension types bar SVG, never a page or script; under private/ any plain extension, same rule as UiMediaNamer
    private function hasAllowedExtension(string $name, string $root): bool
    {
        $extension = strtolower(pathinfo($name, \PATHINFO_EXTENSION));

        if ('public' === $root) {
            return 'svg' !== $extension && \in_array($extension, AllowedUploadExtension::EXTENSIONS, true);
        }

        return 1 === preg_match('/^[a-z0-9]{1,10}$/', $extension);
    }

    // Product pictures are limited to ProductItemMediaType::IMAGE_TYPES, read off the bytes: never an SVG, which runs scripts on the site's origin, nor a disguised page
    private function isPicture(string $path): bool
    {
        return \in_array(mime_content_type($path), ProductItemMediaType::IMAGE_TYPES, true);
    }

    // The products an editor picked to go with this one, replaced whole - a slug this environment holds nowhere (a product left out of the selection that was exported) is skipped rather than created empty
    /**
     * @param array<string, Product> $imported
     */
    private function replaceRelatedProducts(Product $product, array $slugs, array $imported): void
    {
        foreach ($product->getRelatedProducts()->toArray() as $existingRelated) {
            $product->removeRelatedProduct($existingRelated);
        }

        foreach ($slugs as $slug) {
            $related = $imported[$slug] ?? $this->productRepository->findOneBySlug($slug);
            if (null !== $related) {
                $product->addRelatedProduct($related);
            }
        }
    }
}
