<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ShopBundle\Tests\Entity;

use c975L\ConfigBundle\Contract\UserInterface;
use c975L\ShopBundle\Entity\ProductItem;
use c975L\ShopBundle\Entity\ProductItemFile;
use c975L\ShopBundle\Entity\ProductItemMedia;
use Doctrine\Common\EventManager;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Schema\Index;
use Doctrine\DBAL\Schema\Index\IndexedColumn;
use Doctrine\DBAL\Schema\Index\IndexType;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\Mapping\UnderscoreNamingStrategy;
use Doctrine\ORM\ORMSetup;
use Doctrine\ORM\Tools\ResolveTargetEntityListener;
use Doctrine\ORM\Tools\SchemaTool;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

// The image and the file of an item: a lazy collection on their side, so a hydrated media costs no query for its item, and still one item at most, held by the unique column
class ProductItemMediaMappingTest extends TestCase
{
    /** @return iterable<string, array{class-string, string}> */
    public static function media(): iterable
    {
        yield 'image' => [ProductItemMedia::class, 'media_id'];
        yield 'file' => [ProductItemFile::class, 'file_id'];
    }

    /** @return iterable<string, array{class-string}> */
    public static function sides(): iterable
    {
        foreach (self::media() as $name => [$class]) {
            yield $name => [$class];
        }
    }

    // The media's side is a collection, which Doctrine leaves unread until asked for, where an inverse one-to-one is fetched for every media
    /** @param class-string $class */
    #[DataProvider('sides')]
    public function testTheItemIsReadOnlyWhenAskedFor(string $class): void
    {
        $mapping = $this->entityManager()->getClassMetadata($class)->getAssociationMapping('productItems');

        $this->assertSame(ClassMetadata::ONE_TO_MANY, $mapping->type());
        $this->assertSame(ClassMetadata::FETCH_LAZY, $mapping->fetch);
    }

    // The column keeps its unique index: a media still belongs to one item only, and the schema is the same as before
    #[DataProvider('media')]
    public function testTheItemColumnStaysUnique(string $class, string $column): void
    {
        $entityManager = $this->entityManager();
        $metadata = $entityManager->getClassMetadata(ProductItem::class);
        $table = new SchemaTool($entityManager)->getSchemaFromMetadata([$metadata])->getTable($metadata->getTableName());

        $unique = array_filter($table->getIndexes(), static fn (Index $index): bool => IndexType::UNIQUE === $index->getType()
            && [$column] === array_map(static fn (IndexedColumn $indexed): string => $indexed->getColumnName()->toString(), $index->getIndexedColumns()));

        $this->assertCount(1, $unique, $class);
    }

    // Both ends are laid together by the item's setters, the media walking back to it for its path
    public function testBothEndsFollowEachOther(): void
    {
        $media = new ProductItemMedia();
        $file = new ProductItemFile();
        $item = new ProductItem()->setMedia($media)->setFile($file);

        $this->assertSame($item, $media->getProductItem());
        $this->assertSame($item, $file->getProductItem());

        $media->setProductItem(null);
        $this->assertNull($media->getProductItem());
    }

    // The bundle's mapping read on its own, its columns named as the sites name them
    private function entityManager(): EntityManager
    {
        $config = ORMSetup::createAttributeMetadataConfig([\dirname(__DIR__, 2) . '/src/Entity'], true);
        $config->setNamingStrategy(new UnderscoreNamingStrategy(\CASE_LOWER));
        $config->enableNativeLazyObjects(true);
        $config->setUseSchemaEditorApi(true);
        // The site's user is the application's own entity: any mapped one stands in for it, the schema of the item never reading it
        $eventManager = new EventManager();
        $resolver = new ResolveTargetEntityListener();
        $resolver->addResolveTargetEntity(UserInterface::class, ProductItem::class, []);
        $eventManager->addEventSubscriber($resolver);

        return new EntityManager(DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]), $config, $eventManager);
    }
}
