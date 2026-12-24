<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ShopBundle\Tests\Repository;

use c975L\ConfigBundle\Contract\UserInterface;
use c975L\ShopBundle\Entity\Product;
use c975L\ShopBundle\Entity\ProductCategory;
use c975L\ShopBundle\Entity\ProductItem;
use c975L\ShopBundle\Entity\ProductItemFile;
use c975L\ShopBundle\Entity\ProductMedia;
use c975L\ShopBundle\Repository\ProductCategoryRepository;
use c975L\ShopBundle\Repository\ProductRepository;
use Doctrine\Common\EventManager;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Logging\Middleware;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\Mapping\UnderscoreNamingStrategy;
use Doctrine\ORM\ORMSetup;
use Doctrine\ORM\Tools\ResolveTargetEntityListener;
use Doctrine\ORM\Tools\SchemaTool;
use Doctrine\Persistence\ManagerRegistry;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use PHPUnit\Framework\TestCase;
use Psr\Log\AbstractLogger;

// The listing's cards read from a real database: their order, their whole collections and the number of queries they cost
#[RequiresPhpExtension('pdo_sqlite')]
class ProductCardsOnADatabaseTest extends TestCase
{
    private EntityManager $entityManager;

    private ProductRepository $repository;

    /** @var \ArrayObject<int, string> */
    private \ArrayObject $queries;

    // An empty database in memory, the statements it runs kept, and five products filled in
    protected function setUp(): void
    {
        $this->queries = $queries = new \ArrayObject();
        $logger = new class ($queries) extends AbstractLogger {
            /** @param \ArrayObject<int, string> $queries */
            public function __construct(private readonly \ArrayObject $queries)
            {
            }

            // Keeps the statements run, the connection's own messages carrying none
            public function log($level, string | \Stringable $message, array $context = []): void
            {
                if (isset($context['sql'])) {
                    $this->queries->append($context['sql']);
                }
            }
        };

        $config = ORMSetup::createAttributeMetadataConfig([\dirname(__DIR__, 2) . '/src/Entity'], true);
        $config->setNamingStrategy(new UnderscoreNamingStrategy(\CASE_LOWER));
        $config->enableNativeLazyObjects(true);
        $config->setUseSchemaEditorApi(true);
        $config->setMiddlewares([new Middleware($logger)]);
        // The site's user is the application's own entity: any mapped one stands in for it, the cards never reading it
        $resolver = new ResolveTargetEntityListener();
        $resolver->addResolveTargetEntity(UserInterface::class, ProductItem::class, []);
        $eventManager = new EventManager();
        $eventManager->addEventSubscriber($resolver);
        $this->entityManager = new EntityManager(DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true], $config), $config, $eventManager);
        new SchemaTool($this->entityManager)->createSchema($this->entityManager->getMetadataFactory()->getAllMetadata());

        $registry = $this->createStub(ManagerRegistry::class);
        $registry->method('getManagerForClass')->willReturn($this->entityManager);
        $this->repository = new ProductRepository($registry, $this->createStub(ProductCategoryRepository::class));

        // Every product at the same position, so the id alone decides, and its medias stored backwards, so their position does
        $categories = [];
        foreach (['catalog', 'other'] as $slug) {
            $categories[] = $category = new ProductCategory()->setName($slug)->setSlug($slug)->setPosition(0);
            $this->entityManager->persist($category);
        }
        foreach (range(1, 5) as $number) {
            $product = new Product()->setTitle('item-' . $number)->setSlug('item-' . $number)->setDescription('description')->setHidden(false)->setPosition(1)->setCreation(new \DateTimeImmutable('2026-01-01'))->setModification(new \DateTimeImmutable('2026-01-01'));
            foreach ($categories as $category) {
                $product->addCategory($category);
            }
            foreach ([2, 1] as $position) {
                $product->addMedia(new ProductMedia()->setName('item-' . $number . '-media-' . $position)->setPosition($position)->setUpdatedAt(new \DateTimeImmutable()));
                $product->addItem(new ProductItem()->setTitle('choice-' . $position)->setSlug('item-' . $number . '-choice-' . $position)->setDescription('description')->setCreation(new \DateTimeImmutable('2026-01-01'))->setModification(new \DateTimeImmutable('2026-01-01'))->setPosition($position)->setPrice(100)->setCurrency('eur')->setVat(0)->setFile(new ProductItemFile()->setName('item-' . $number . '-file-' . $position)->setUpdatedAt(new \DateTimeImmutable())));
            }
            $this->entityManager->persist($product);
        }
        $this->entityManager->flush();
    }

    // Every card holds its collections whole and in order, whatever their number, in a query for the products and one per collection
    public function testTheListingReadsEachCollectionInOneQuery(): void
    {
        $products = $this->read($this->repository->findAllSorted(...));

        $this->assertCount(4, $this->queries);
        $this->assertSame(['item-1', 'item-2', 'item-3', 'item-4', 'item-5'], $this->slugs($products));
        $this->assertCardsWhole($products);
        $this->assertCount(4, $this->queries);
    }

    // The pages cut in SQL put end to end are the listing itself
    public function testThePagesFollowTheListing(): void
    {
        $listing = $this->slugs($this->read($this->repository->findAllSorted(...)));
        $pages = array_map(fn (int $offset): array => $this->slugs($this->read(fn (): array => $this->repository->findPageSorted(null, $offset, 2))), [0, 2, 4, 6]);

        $this->assertSame([2, 2, 1, 0], array_map(\count(...), $pages));
        $this->assertSame($listing, array_merge(...$pages));
    }

    // A category's cards keep every category of theirs, not the one they were matched on
    public function testACategoryReadsItsCardsWhole(): void
    {
        $products = $this->read(fn (): array => $this->repository->findByCategorySlug('other'));

        $this->assertCount(5, $products);
        $this->assertCardsWhole($products);
        $this->assertSame([], $this->read(fn (): array => $this->repository->findByCategorySlug('none')));
    }

    // A draw reads the cards drawn and no other
    public function testADrawReadsOnlyItsCards(): void
    {
        $products = $this->read(fn (): array => $this->repository->findRandomProducts(2, [1]));

        $this->assertCount(2, array_unique($this->slugs($products)));
        $this->assertNotContains('item-1', $this->slugs($products));
        $this->assertCount(2, $this->entityManager->getUnitOfWork()->getIdentityMap()[Product::class]);
        $this->assertCardsWhole($products);
    }

    // Runs a read on an empty entity manager, its queries alone counted
    /**
     * @param callable(): array<Product> $read
     *
     * @return array<Product>
     */
    private function read(callable $read): array
    {
        $this->entityManager->clear();
        $this->queries->exchangeArray([]);

        return $read();
    }

    // What a listing is compared by
    /**
     * @param array<Product> $products
     *
     * @return list<?string>
     */
    private function slugs(array $products): array
    {
        return array_values(array_map(static fn (Product $product): ?string => $product->getSlug(), $products));
    }

    // Each card holds its two medias and items in order, its two categories and its file
    /** @param array<Product> $products */
    private function assertCardsWhole(array $products): void
    {
        foreach ($products as $product) {
            $this->assertSame([$product->getSlug() . '-media-1', $product->getSlug() . '-media-2'], array_values($product->getMedias()->map(static fn (ProductMedia $media): ?string => $media->getName())->toArray()));
            $this->assertSame(['choice-1', 'choice-2'], array_values($product->getItems()->map(static fn (ProductItem $item): ?string => $item->getTitle())->toArray()));
            $this->assertCount(2, $product->getCategories());
            $this->assertSame($product->getSlug() . '-file-1', $product->getItems()->first()->getFile()?->getName());
        }
    }
}
