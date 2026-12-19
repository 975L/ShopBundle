<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ShopBundle\Tests\Service;

use c975L\ConfigBundle\Service\SiteLocales;
use c975L\ShopBundle\Entity\Product;
use c975L\ShopBundle\Entity\ProductItem;
use c975L\ShopBundle\Entity\ProductItemFile;
use c975L\ShopBundle\Repository\ProductItemRepository;
use c975L\ShopBundle\Repository\ProductRepository;
use c975L\ShopBundle\Service\ProductCatalogWriter;
use c975L\ShopBundle\Service\ShopTranslator;
use c975L\UiBundle\Model\CatalogProduct;
use c975L\UiBundle\Model\CatalogProductItem;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\String\Slugger\AsciiSlugger;
use Vich\UploaderBundle\FileAbstraction\ReplacingFile;

// A catalog's product is created once under its key, then only its items' files and prices follow the catalog - an item it no longer lists is hidden, and a file is copied in again only when it changed
class ProductCatalogWriterTest extends TestCase
{
    private string $projectDir;

    /** @var list<array{?object, ?string}> each new item's file and slug, as they stood when it was persisted */
    private array $itemsAtPersist = [];

    protected function setUp(): void
    {
        $this->projectDir = sys_get_temp_dir() . '/catalog-writer-' . uniqid();
        mkdir($this->projectDir . '/private/medias', 0o777, true);
        file_put_contents($this->projectDir . '/loup.epub', 'epub v1');
        file_put_contents($this->projectDir . '/private/medias/loup.epub', 'epub v1');
    }

    protected function tearDown(): void
    {
        unlink($this->projectDir . '/private/medias/loup.epub');
        unlink($this->projectDir . '/loup.epub');
        rmdir($this->projectDir . '/private/medias');
        rmdir($this->projectDir . '/private');
        rmdir($this->projectDir);
    }

    public function testAProductMissingIsCreatedWithItsItems(): void
    {
        $persisted = [];
        $this->writer(null, $persisted)->write($this->catalogProduct());

        $product = $persisted[0];
        $this->assertInstanceOf(Product::class, $product);
        $this->assertSame('book-12', $product->getCatalogKey());
        $this->assertSame('le-loup', $product->getSlug());
        $item = $product->getItems()->first();
        $this->assertSame('book-12-digital-epub', $item->getCatalogKey());
        $this->assertSame(299, $item->getPrice());
        $this->assertSame('eur', $item->getCurrency());
        $this->assertInstanceOf(ReplacingFile::class, $item->getFile()->getFile());
    }

    // A product coming out today or later is shown by its day, one already out or undated waits for the editor
    #[DataProvider('releaseDays')]
    public function testANewProductIsShownByItsDay(?string $day, bool $hidden): void
    {
        $item = new CatalogProductItem('book-12-digital-epub', 'EPUB', $this->projectDir . '/loup.epub');

        $persisted = [];
        $this->writer(null, $persisted)->write(new CatalogProduct('book-12', 'Le Loup', '<p>Un loup.</p>', [$item], availableAt: null === $day ? null : new \DateTimeImmutable($day)));

        $this->assertSame($hidden, $persisted[0]->isHidden());
    }

    /** @return iterable<string, array{?string, bool}> */
    public static function releaseDays(): iterable
    {
        yield 'undated' => [null, true];
        yield 'already out' => ['yesterday', true];
        yield 'out today' => ['today', false];
        yield 'to come' => ['+10 days', false];
    }

    // A product the editor hid stays hidden, its day to come or not
    public function testAnExistingProductHiddenStaysHidden(): void
    {
        $product = new Product()->setCatalogKey('book-12')->setSlug('le-loup')->setHidden(true);

        $persisted = [];
        $this->writer($product, $persisted)->write(new CatalogProduct('book-12', 'Le Loup', '<p>Un loup.</p>', [], availableAt: new \DateTimeImmutable('+10 days')));

        $this->assertTrue($product->isHidden());
    }

    // Vich uploads in prePersist: the file and the slug its path is built from are there before the item is persisted
    public function testANewItemCarriesItsFileAndSlugWhenPersisted(): void
    {
        $product = new Product()->setCatalogKey('book-12')->setSlug('le-loup');

        $persisted = [];
        $this->writer($product, $persisted)->write($this->catalogProduct());

        $this->assertInstanceOf(ReplacingFile::class, $this->itemsAtPersist[0][0]);
        $this->assertSame('format-epub', $this->itemsAtPersist[0][1]);
    }

    // The item key is unique over the table: an item another product holds is moved here, not written twice
    public function testAnItemHeldByAnotherProductIsMovedRatherThanDuplicated(): void
    {
        $item = new ProductItem()->setCatalogKey('book-12-digital-epub')->setTitle('EPUB')->setFile(new ProductItemFile()->setName('medias/loup.epub'));
        new Product()->setCatalogKey('book-11')->addItem($item);
        $product = new Product()->setCatalogKey('book-12');

        $persisted = [];
        $this->writer($product, $persisted, [$item])->write($this->catalogProduct());

        $this->assertSame($product, $item->getProduct());
        $this->assertCount(1, $product->getItems());
    }

    // A new item without a price is sold at 0 and shown, its title cut to the column's 50 characters
    public function testANewItemWithoutPriceIsWrittenAtZeroWithItsTitleCut(): void
    {
        $product = new Product()->setCatalogKey('book-12')->setSlug('le-loup');
        $title = str_repeat('Le Loup ', 10);

        $persisted = [];
        $this->writer($product, $persisted)->write(new CatalogProduct('book-12', 'Le Loup', '<p>Un loup.</p>', [
            new CatalogProductItem('book-12-digital-epub', $title, $this->projectDir . '/loup.epub'),
        ]));

        $item = $product->getItems()->first();
        $this->assertSame(0, $item->getPrice());
        $this->assertFalse($item->isHidden());
        $this->assertSame(50, mb_strlen($item->getTitle()));
        $this->assertSame($title, $item->getDescription());
    }

    // The day the catalog says the product comes out is the product's, none leaving the shop's own
    public function testTheCatalogsDayIsTheProducts(): void
    {
        $product = new Product()->setCatalogKey('book-12')->setSlug('le-loup')->setAvailableAt(new \DateTimeImmutable('2026-01-01'));
        $items = [new CatalogProductItem('book-12-digital-epub', 'Format EPUB', $this->projectDir . '/loup.epub')];

        $persisted = [];
        $this->writer($product, $persisted)->write(new CatalogProduct('book-12', 'Le Loup', '<p>Un loup.</p>', $items));
        $this->assertEquals(new \DateTimeImmutable('2026-01-01'), $product->getAvailableAt());

        $releaseDay = new \DateTimeImmutable('tomorrow');
        $this->writer($product, $persisted)->write(new CatalogProduct('book-12', 'Le Loup', '<p>Un loup.</p>', $items, availableAt: $releaseDay));
        $this->assertEquals($releaseDay, $product->getAvailableAt());
        $this->assertFalse($product->isReleased());
    }

    // A new item's text is the catalog's description when it gives one
    public function testANewItemTakesTheCatalogsDescription(): void
    {
        $product = new Product()->setCatalogKey('book-12')->setSlug('le-loup');

        $persisted = [];
        $this->writer($product, $persisted)->write(new CatalogProduct('book-12', 'Le Loup', '<p>Un loup.</p>', [
            new CatalogProductItem('book-12-digital-epub', 'Format EPUB', $this->projectDir . '/loup.epub', 299, description: ['fr' => 'Une voix lit le texte.']),
        ]));

        $this->assertSame('Une voix lit le texte.', $product->getItems()->first()->getDescription());
    }

    // A blank text is no text: the new item falls back on its title rather than on a column that refuses it
    public function testABlankDescriptionFallsBackOnTheTitle(): void
    {
        $product = new Product()->setCatalogKey('book-12')->setSlug('le-loup');

        $persisted = [];
        $this->writer($product, $persisted)->write(new CatalogProduct('book-12', 'Le Loup', '<p>Un loup.</p>', [
            new CatalogProductItem('book-12-digital-epub', 'Format EPUB', $this->projectDir . '/loup.epub', 299, description: ['fr' => '  ']),
        ]));

        $this->assertSame('Format EPUB', $product->getItems()->first()->getDescription());
    }

    // The editor's choice to hide an item survives the next write
    public function testAnItemTheEditorHidStaysHidden(): void
    {
        $item = new ProductItem()->setCatalogKey('book-12-digital-epub')->setTitle('EPUB')->setHidden(true)->setFile(new ProductItemFile()->setName('medias/loup.epub'));
        $product = new Product()->setCatalogKey('book-12')->addItem($item);

        $persisted = [];
        $this->writer($product, $persisted)->write($this->catalogProduct());

        $this->assertTrue($item->isHidden());
    }

    // An item the catalog had set aside is shown again once the catalog sells it again
    public function testAnItemTheCatalogSetAsideIsShownAgain(): void
    {
        $item = new ProductItem()->setCatalogKey('book-12-digital-epub')->setTitle('EPUB')->setHidden(true)->setWithdrawn(true)->setFile(new ProductItemFile()->setName('medias/loup.epub'));
        $product = new Product()->setCatalogKey('book-12')->addItem($item);

        $persisted = [];
        $this->writer($product, $persisted)->write($this->catalogProduct());

        $this->assertFalse($item->isHidden());
        $this->assertFalse($item->isWithdrawn());
    }

    // An item the editor hid is not taken for one the catalog set aside when the catalog drops it
    public function testAnItemTheEditorHidIsNotMarkedWithdrawn(): void
    {
        $kept = new ProductItem()->setCatalogKey('book-12-digital-epub')->setTitle('EPUB')->setFile(new ProductItemFile()->setName('medias/loup.epub'));
        $hidden = new ProductItem()->setCatalogKey('book-12-digital-pdf')->setTitle('PDF')->setHidden(true);
        $product = new Product()->setCatalogKey('book-12')->addItem($kept)->addItem($hidden);

        $persisted = [];
        $this->writer($product, $persisted)->write($this->catalogProduct());

        $this->assertTrue($hidden->isHidden());
        $this->assertFalse($hidden->isWithdrawn());
    }

    // An item already written takes the catalog's title and text again - an EPUB now read aloud says so - its slug kept for the links given out
    public function testAnExistingItemFollowsTheCatalogsTitleAndText(): void
    {
        $item = new ProductItem()->setCatalogKey('book-12-digital-epub')->setTitle('EPUB')->setSlug('epub')->setFile(new ProductItemFile()->setName('medias/loup.epub'));
        $product = new Product()->setCatalogKey('book-12')->addItem($item);
        $catalogProduct = new CatalogProduct('book-12', 'Le Loup', '<p>Un loup.</p>', [
            new CatalogProductItem('book-12-digital-epub', 'Format EPUB lu à voix haute', $this->projectDir . '/loup.epub', 299, description: ['fr' => 'Une voix lit le texte.']),
        ]);

        $persisted = [];
        $this->writer($product, $persisted, found: $item)->write($catalogProduct);

        $this->assertSame('Format EPUB lu à voix haute', $item->getTitle());
        $this->assertSame('Une voix lit le texte.', $item->getDescription());
        $this->assertSame('epub', $item->getSlug());
    }

    // An item already written keeps the editor's text when the catalog gives none, its title alone following the catalog's
    public function testAnExistingItemKeepsTheEditorsTextWhenTheCatalogGivesNone(): void
    {
        $item = new ProductItem()->setCatalogKey('book-12-digital-epub')->setTitle('EPUB')->setSlug('epub')->setDescription('Le texte de l\'éditeur.')->setFile(new ProductItemFile()->setName('medias/loup.epub'));
        $product = new Product()->setCatalogKey('book-12')->addItem($item);

        $persisted = [];
        $this->writer($product, $persisted, found: $item)->write(new CatalogProduct('book-12', 'Le Loup', '<p>Un loup.</p>', [
            new CatalogProductItem('book-12-digital-epub', 'Format EPUB', $this->projectDir . '/loup.epub', 299),
        ]));

        $this->assertSame('Format EPUB', $item->getTitle());
        $this->assertSame('Le texte de l\'éditeur.', $item->getDescription());
    }

    // The catalog's barcode is written on a new item and on an existing one, while an item the catalog gives none keeps the editor's
    public function testTheCatalogsGtinIsWrittenAndAMissingOneKeepsTheEditors(): void
    {
        $item = new ProductItem()->setCatalogKey('book-12-digital-epub')->setTitle('EPUB')->setSlug('epub')->setGtin('9780000000002')->setFile(new ProductItemFile()->setName('medias/loup.epub'));
        $product = new Product()->setCatalogKey('book-12')->addItem($item);

        $persisted = [];
        $this->writer($product, $persisted, found: $item)->write(new CatalogProduct('book-12', 'Le Loup', '<p>Un loup.</p>', [
            new CatalogProductItem('book-12-digital-epub', 'Format EPUB', $this->projectDir . '/loup.epub', 299),
        ]));
        $this->assertSame('9780000000002', $item->getGtin());

        $this->writer($product, $persisted, found: $item)->write(new CatalogProduct('book-12', 'Le Loup', '<p>Un loup.</p>', [
            new CatalogProductItem('book-12-digital-epub', 'Format EPUB', $this->projectDir . '/loup.epub', 299, gtin: '9782953285901'),
        ]));
        $this->assertSame('9782953285901', $item->getGtin());

        $created = new Product()->setCatalogKey('book-13')->setSlug('le-renard');
        $this->writer($created, $persisted)->write(new CatalogProduct('book-13', 'Le Renard', '<p>Un renard.</p>', [
            new CatalogProductItem('book-13-digital-epub', 'Format EPUB', $this->projectDir . '/loup.epub', 299, gtin: '9782953285918'),
        ]));
        $this->assertSame('9782953285918', $created->getItems()->first()->getGtin());
    }

    // The product takes the language the catalog writes it in, and keeps its own when the catalog gives none
    public function testTheProductTakesTheCatalogsLanguage(): void
    {
        $product = new Product()->setCatalogKey('book-12')->setSlug('le-loup')->setLanguage('fr');
        $items = [new CatalogProductItem('book-12-digital-epub', 'Format EPUB', $this->projectDir . '/loup.epub', 299)];

        $persisted = [];
        $this->writer($product, $persisted)->write(new CatalogProduct('book-12', 'Le Loup', '<p>Un loup.</p>', $items));
        $this->assertSame('fr', $product->getLanguage());

        $this->writer($product, $persisted)->write(new CatalogProduct('book-12', 'The Wolf', '<p>A wolf.</p>', $items, language: 'en'));
        $this->assertSame('en', $product->getLanguage());
    }

    // The catalog's other languages are stored as the item's translations, its default one written on the row
    public function testOtherLanguagesAreStoredAsTranslations(): void
    {
        $item = new ProductItem()->setCatalogKey('book-12-digital-epub')->setTitle('EPUB')->setSlug('epub')->setFile(new ProductItemFile()->setName('medias/loup.epub'));
        $product = new Product()->setCatalogKey('book-12')->addItem($item);
        $shopTranslator = $this->createMock(ShopTranslator::class);
        $shopTranslator->expects($this->once())->method('store')->with($item, 'en', ['description' => 'A voice reads the text.']);

        $persisted = [];
        $this->writer($product, $persisted, found: $item, shopTranslator: $shopTranslator)->write(new CatalogProduct('book-12', 'Le Loup', '<p>Un loup.</p>', [
            new CatalogProductItem('book-12-digital-epub', 'Format EPUB', $this->projectDir . '/loup.epub', 299, description: ['fr' => 'Une voix lit le texte.', 'en' => 'A voice reads the text.']),
        ]));

        $this->assertSame('Une voix lit le texte.', $item->getDescription());
    }

    // An item read back for an import carries its text in every language it has
    public function testItemsWithFileReadsTheTextInEveryLanguage(): void
    {
        $item = new ProductItem()->setTitle('EPUB')->setSlug('epub')->setDescription('Une voix lit le texte.')->setFile(new ProductItemFile()->setName('medias/loup.epub'));
        $repository = $this->createStub(ProductItemRepository::class);
        $repository->method('findWithFile')->willReturn([$item]);
        $shopTranslator = $this->createStub(ShopTranslator::class);
        $shopTranslator->method('all')->willReturn(['en' => ['title' => 'EPUB', 'description' => 'A voice reads the text.'], 'es' => ['description' => null]]);

        $persisted = [];
        $writer = new ProductCatalogWriter($this->entityManager($persisted), $this->createStub(ProductRepository::class), $repository, new AsciiSlugger(), new SiteLocales(['fr', 'en', 'es'], 'fr'), $shopTranslator, $this->projectDir);

        $this->assertSame(['fr' => 'Une voix lit le texte.', 'en' => 'A voice reads the text.'], $writer->itemsWithFile()[0]->description);
    }

    // A key another row already carries is left to it, the other key still stamped
    public function testSetKeysLeavesAKeyTakenElsewhere(): void
    {
        $item = new ProductItem()->setTitle('EPUB');
        $product = new Product()->addItem($item);
        $other = new Product()->setCatalogKey('book-12');

        $persisted = [];
        $this->writer($other, $persisted, [], $item)->setKeys(7, 'book-12', 'book-12-digital-epub');

        $this->assertNull($product->getCatalogKey());
        $this->assertSame('book-12-digital-epub', $item->getCatalogKey());
    }

    public function testAnExistingProductKeepsItsTextAndHidesWhatTheCatalogDropped(): void
    {
        $product = new Product()->setCatalogKey('book-12')->setTitle('Titre du shop');
        $kept = new ProductItem()->setCatalogKey('book-12-digital-epub')->setTitle('EPUB')->setPrice(500)->setFile(new ProductItemFile()->setName('medias/loup.epub'));
        $dropped = new ProductItem()->setCatalogKey('book-12-digital-pdf')->setTitle('PDF');
        $ownItem = new ProductItem()->setTitle('Livre imprimé');
        $product->addItem($kept)->addItem($dropped)->addItem($ownItem);

        $persisted = [];
        $this->writer($product, $persisted)->write($this->catalogProduct());

        $this->assertSame([], $persisted);
        $this->assertSame('Titre du shop', $product->getTitle());
        $this->assertSame(299, $kept->getPrice());
        // The same content: no copy
        $this->assertNull($kept->getFile()->getFile());
        $this->assertTrue($dropped->isHidden());
        $this->assertTrue($dropped->isWithdrawn());
        $this->assertFalse($ownItem->isHidden());
    }

    // A file of the same size changed since it was copied is copied in again
    public function testAFileChangedSinceItWasCopiedIsCopiedAgain(): void
    {
        touch($this->projectDir . '/loup.epub', time() + 60);
        $item = new ProductItem()->setCatalogKey('book-12-digital-epub')->setTitle('EPUB')->setFile(new ProductItemFile()->setName('medias/loup.epub'));
        $product = new Product()->setCatalogKey('book-12')->addItem($item);

        $persisted = [];
        $this->writer($product, $persisted)->write($this->catalogProduct());

        $this->assertInstanceOf(ReplacingFile::class, $item->getFile()->getFile());
    }

    private function catalogProduct(): CatalogProduct
    {
        return new CatalogProduct('book-12', 'Le Loup', '<p>Un loup.</p>', [
            new CatalogProductItem('book-12-digital-epub', 'Format EPUB', $this->projectDir . '/loup.epub', 299),
        ]);
    }

    /**
     * @param list<object>      $persisted
     * @param list<ProductItem> $otherItems items held by other products, found by their key too
     */
    private function writer(?Product $existing, array &$persisted, array $otherItems = [], ?ProductItem $found = null, ?ShopTranslator $shopTranslator = null): ProductCatalogWriter
    {
        $productRepository = $this->createStub(ProductRepository::class);
        $productRepository->method('findOneBy')->willReturnCallback(static fn (array $criteria): ?Product => isset($criteria['catalogKey']) ? $existing : null);

        $items = $existing instanceof Product ? [...$existing->getItems()->toArray(), ...$otherItems] : $otherItems;

        return new ProductCatalogWriter($this->entityManager($persisted), $productRepository, $this->itemRepository($items, $found), new AsciiSlugger(), new SiteLocales(['fr', 'en'], 'fr'), $shopTranslator ?? $this->createStub(ShopTranslator::class), $this->projectDir);
    }

    /** @param list<ProductItem> $items */
    private function itemRepository(array $items, ?ProductItem $found): ProductItemRepository
    {
        $repository = $this->createStub(ProductItemRepository::class);
        $repository->method('find')->willReturn($found);
        $repository->method('findOneBy')->willReturnCallback(static function (array $criteria) use ($items): ?ProductItem {
            foreach ($items as $item) {
                if ($criteria['catalogKey'] === $item->getCatalogKey()) {
                    return $item;
                }
            }

            return null;
        });

        return $repository;
    }

    // Records the products persisted, and each new item's file and slug as they stood at that moment
    /** @param list<object> $persisted */
    private function entityManager(array &$persisted): EntityManagerInterface
    {
        $entityManager = $this->createStub(EntityManagerInterface::class);
        $entityManager->method('persist')->willReturnCallback(function (object $entity) use (&$persisted): void {
            if ($entity instanceof Product) {
                $persisted[] = $entity;
            }
            if ($entity instanceof ProductItem) {
                $this->itemsAtPersist[] = [$entity->getFile()?->getFile(), $entity->getSlug()];
            }
        });

        return $entityManager;
    }
}
