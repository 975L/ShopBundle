<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ShopBundle\Service;

use c975L\ConfigBundle\Service\SiteLocales;
use c975L\ShopBundle\Entity\Product;
use c975L\ShopBundle\Entity\ProductItem;
use c975L\ShopBundle\Entity\ProductItemFile;
use c975L\ShopBundle\Entity\ProductMedia;
use c975L\ShopBundle\Repository\ProductItemRepository;
use c975L\ShopBundle\Repository\ProductRepository;
use c975L\UiBundle\Contract\ProductCatalogWriterInterface;
use c975L\UiBundle\Model\CatalogProduct;
use c975L\UiBundle\Model\CatalogProductItem;
use c975L\UiBundle\Service\UniqueSlug;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\String\Slugger\SluggerInterface;
use Vich\UploaderBundle\FileAbstraction\ReplacingFile;

// Shop side of ProductCatalogWriterInterface: writes another bundle's products under their key, copying files through Vich and leaving the source
#[AsAlias(ProductCatalogWriterInterface::class)]
class ProductCatalogWriter implements ProductCatalogWriterInterface
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly ProductRepository $productRepository,
        private readonly ProductItemRepository $productItemRepository,
        private readonly SluggerInterface $slugger,
        private readonly SiteLocales $siteLocales,
        private readonly ShopTranslator $shopTranslator,
        #[Autowire(param: 'kernel.project_dir')]
        private readonly string $projectDir,
    ) {
    }

    // Writes the catalog's product and its items, see ProductCatalogWriterInterface
    public function write(CatalogProduct $catalogProduct): void
    {
        $product = $this->productRepository->findOneBy(['catalogKey' => $catalogProduct->key]);
        // Nothing to sell and nothing sold yet: no empty product is made
        if (null === $product && [] === $catalogProduct->items) {
            return;
        }
        $product ??= $this->create($catalogProduct);

        // The language follows the catalog's, the one thing of the product besides its items that does: it says what the texts were written in, not how the editor dressed them
        if (null !== $catalogProduct->language) {
            $product->setLanguage($catalogProduct->language);
        }

        // The day it comes out follows the catalog's too, so a product shown ahead of it says only that day and sells nothing
        if (null !== $catalogProduct->availableAt) {
            $product->setAvailableAt($catalogProduct->availableAt);
        }

        $keys = [];
        $translations = [];
        foreach ($catalogProduct->items as $catalogItem) {
            $translations[] = [$this->writeItem($product, $catalogItem), array_diff_key($this->descriptions($catalogItem), [$this->siteLocales->getDefaultLocale() => true])];
            $keys[] = $catalogItem->key;
        }

        // An item the catalog no longer sells is set aside, never deleted: the orders and downloads already made point at it. One the editor hid already stays theirs
        foreach ($product->getItems() as $item) {
            if (null !== $item->getCatalogKey() && !$item->isHidden() && !\in_array($item->getCatalogKey(), $keys, true)) {
                $item->setHidden(true)->setWithdrawn(true);
            }
        }

        $this->entityManager->flush();

        // The other languages' texts once each item has its id, only those the catalog gives: one it leaves out keeps what the editor translated
        foreach ($translations as [$item, $descriptions]) {
            foreach ($descriptions as $locale => $description) {
                $this->shopTranslator->store($item, $locale, ['description' => $description]);
            }
        }
    }

    // Every item holding a file still on disk, for a one-shot import into the catalog
    public function itemsWithFile(): array
    {
        $items = [];
        foreach ($this->productItemRepository->findWithFile() as $item) {
            $file = $item->getFile();
            $path = $this->projectDir . '/' . $file?->getPrivateDirectory() . '/' . $file?->getName();
            if (!is_file($path)) {
                continue;
            }

            $items[] = new CatalogProductItem(
                key: $item->getCatalogKey(),
                title: (string) $item->getTitle(),
                filePath: $path,
                price: $item->getPrice(),
                currency: strtoupper($item->getCurrency()),
                id: $item->getId(),
                slug: $item->getSlug(),
                productSlug: $item->getProduct()?->getSlug(),
                productTitle: $item->getProduct()?->getTitle(),
                description: $this->readDescriptions($item),
            );
        }

        return $items;
    }

    // Stamps the keys an import matched, so that the next write() finds the rows - a key another row already carries is left there, the import going on with this one unlinked
    public function setKeys(int $itemId, string $productKey, string $itemKey): void
    {
        $item = $this->productItemRepository->find($itemId);
        if (null === $item) {
            return;
        }

        if (\in_array($this->productItemRepository->findOneBy(['catalogKey' => $itemKey]), [null, $item], true)) {
            $item->setCatalogKey($itemKey);
        }
        $product = $item->getProduct();
        if (null !== $product && \in_array($this->productRepository->findOneBy(['catalogKey' => $productKey]), [null, $product], true)) {
            $product->setCatalogKey($productKey);
        }
        $this->entityManager->flush();
    }

    // First write of a catalog product: hidden until the editor shows it, unless released today or later, in which case its date reveals it
    private function create(CatalogProduct $catalogProduct): Product
    {
        $product = new Product()
            ->setCatalogKey($catalogProduct->key)
            ->setTitle(mb_substr($catalogProduct->title, 0, 100))
            ->setSlug($this->freeSlug($catalogProduct->title))
            ->setDescription($catalogProduct->description)
            ->setHidden(null === $catalogProduct->availableAt || $catalogProduct->availableAt < new \DateTimeImmutable('today'));

        if (null !== $catalogProduct->coverPath && is_file($catalogProduct->coverPath)) {
            $media = new ProductMedia();
            $media->setFile(new ReplacingFile($catalogProduct->coverPath));
            $product->addMedia($media);
        }

        $this->entityManager->persist($product);

        return $product;
    }

    // Creates or moves the item under the catalog's key, updating title, text, price and a changed file; visibility stays the editor's unless set aside
    private function writeItem(Product $product, CatalogProductItem $catalogItem): ProductItem
    {
        // The key is unique table-wide, so lookup spans it and a renamed product key brings its items; only addItem(), since removeItem() would delete the row
        $item = $this->productItemRepository->findOneBy(['catalogKey' => $catalogItem->key]);
        if (null !== $item) {
            $product->addItem($item);
        }

        // A new item gets its file and its slug before it is persisted: Vich uploads in prePersist, and builds its path from both slugs
        if (null === $item) {
            $file = new ProductItemFile();
            $file->setFile(new ReplacingFile($catalogItem->filePath));
            $item = new ProductItem()
                ->setCatalogKey($catalogItem->key)
                ->setTitle(mb_substr($catalogItem->title, 0, 50))
                ->setSlug(ProductItem::slugFor($catalogItem->title))
                ->setDescription($this->descriptions($catalogItem)[$this->siteLocales->getDefaultLocale()] ?? $catalogItem->title)
                ->setPrice($catalogItem->price ?? 0)
                ->setCurrency(strtolower($catalogItem->currency))
                ->setGtin($catalogItem->gtin)
                ->setFile($file);
            $product->addItem($item);
            $this->entityManager->persist($item);

            return $item;
        }

        // An item the catalog had set aside is shown again now that it sells it again, one the editor hid staying hidden
        if ($item->isWithdrawn()) {
            $item->setHidden(false);
        }

        $this->updateItem($item, $catalogItem);

        return $item;
    }

    // An item already written: its title, its text, its price and its barcode taken again from the catalog, its file copied in again only when it changed
    private function updateItem(ProductItem $item, CatalogProductItem $catalogItem): void
    {
        // Title follows the catalog, text only if the catalog gives one, and the slug stays since it is in links already handed out
        $item
            ->setTitle(mb_substr($catalogItem->title, 0, 50))
            ->setCurrency(strtolower($catalogItem->currency));
        $description = $this->descriptions($catalogItem)[$this->siteLocales->getDefaultLocale()] ?? null;
        if (null !== $description) {
            $item->setDescription($description);
        }
        if (null !== $catalogItem->price) {
            $item->setPrice($catalogItem->price);
        }
        if (null !== $catalogItem->gtin) {
            $item->setGtin($catalogItem->gtin);
        }

        $file = $item->getFile() ?? new ProductItemFile();
        $item->setFile($file);
        $current = $this->projectDir . '/' . $file->getPrivateDirectory() . '/' . $file->getName();
        // Compared on size and date rather than read through: the copy is never newer than the catalog's file it was made of, and a recording runs to hundreds of megabytes on every save of the book
        if (null === $file->getName() || !is_file($current) || filesize($current) !== filesize($catalogItem->filePath) || filemtime($catalogItem->filePath) > filemtime($current)) {
            $file->setFile(new ReplacingFile($catalogItem->filePath));
        }
    }

    // The catalog's texts with a blank one dropped, which would otherwise be written over a column that refuses it
    /** @return array<string, string> */
    private function descriptions(CatalogProductItem $catalogItem): array
    {
        return array_filter($catalogItem->description, static fn (string $description): bool => '' !== trim($description));
    }

    // The item's text in every language it has, its own first - what an import reads back
    /** @return array<string, string> */
    private function readDescriptions(ProductItem $item): array
    {
        $descriptions = [$this->siteLocales->getDefaultLocale() => (string) $item->getUntranslated('description')];
        foreach ($this->shopTranslator->all($item) as $locale => $values) {
            $descriptions[$locale] = (string) ($values['description'] ?? '');
        }

        return array_filter($descriptions, static fn (string $description): bool => '' !== trim($description));
    }

    // The title's slug, numbered when another product already answers to it
    private function freeSlug(string $title): string
    {
        return UniqueSlug::build(
            $this->slugger,
            mb_substr($title, 0, 90),
            fn (string $candidate): bool => null !== $this->productRepository->findOneBy(['slug' => $candidate]),
        );
    }
}
