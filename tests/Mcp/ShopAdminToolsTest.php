<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ShopBundle\Tests\Mcp;

use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\ShopBundle\Entity\Product;
use c975L\ShopBundle\Entity\ProductItem;
use c975L\ShopBundle\Entity\ShopSettings;
use c975L\ShopBundle\Mcp\ShopAdminTools;
use c975L\ShopBundle\Mcp\ShopMcpAccess;
use c975L\ShopBundle\Service\ProductTrash;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use Mcp\Server\Exception\ToolCallException;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\String\Slugger\AsciiSlugger;
use Symfony\Component\Validator\ConstraintViolationList;
use Symfony\Component\Validator\Validator\ValidatorInterface;

// The administrator's catalog tools: items with their prices, a product shown only with an item on sale, the recycle bin through the screen's own service, the shop page's intro
class ShopAdminToolsTest extends TestCase
{
    private Product $product;

    protected function setUp(): void
    {
        $this->product = new Product()->setTitle('item-1')->setSlug('item-1');
    }

    // An item added with its title and price, changed in the fields given, an unknown field or a missing price refused
    public function testSaveItem(): void
    {
        $tools = $this->tools();
        $saved = $tools->saveItem(1, null, ['title' => 'item-2', 'price' => '1500', 'vat' => '5.5', 'hidden' => false]);

        $this->assertSame(1500, $saved['price']);
        $this->assertSame(5.5, $saved['vat']);
        $this->assertCount(1, $this->product->getItems());
        $this->assertStringContainsString('title and its price', $this->refusal(static fn (): array => $tools->saveItem(1, null, ['title' => 'item-3'])));
        $this->assertStringContainsString('among title', $this->refusal(static fn (): array => $tools->saveItem(1, null, ['colour' => 'red'])));
        $this->assertStringContainsString('whole number', $this->refusal(static fn (): array => $tools->saveItem(1, null, ['title' => 'item-3', 'price' => 'free'])));
        $this->assertStringContainsString('whole number', $this->refusal(static fn (): array => $tools->saveItem(1, null, ['title' => 'item-3', 'price' => '12.50'])));
        $this->assertStringContainsString('true or false', $this->refusal(static fn (): array => $tools->saveItem(1, null, ['title' => 'item-3', 'price' => 1200, 'hidden' => 'maybe'])));
        $this->assertTrue($tools->saveItem(1, null, ['title' => 'item-4', 'price' => 900, 'hidden' => 'true'])['hidden']);
    }

    // A template answers as unknown, as shop_get does
    public function testTemplateUnknown(): void
    {
        $this->product->setTemplate(true);
        $tools = $this->tools();

        $this->assertStringContainsString('No product 1', $this->refusal(static fn (): array => $tools->visibility(1, false)));
        $this->assertStringContainsString('No product 1', $this->refusal(static fn (): array => $tools->items(1)));
    }

    // The shop page's intro written trimmed, an empty one cleared
    public function testSettings(): void
    {
        $tools = $this->tools();

        $this->assertSame('intro-1', $tools->editSettings(' intro-1 ')['intro']);
        $this->assertNull($tools->editSettings('  ')['intro']);
    }

    // A product shows only with an item on sale
    public function testVisibility(): void
    {
        $tools = $this->tools();
        $this->assertStringContainsString('no item on sale', $this->refusal(static fn (): array => $tools->visibility(1, false)));

        $this->product->addItem(new ProductItem()->setTitle('item-2')->setPrice(1500));
        $this->assertFalse($tools->visibility(1, false)['hidden']);
    }

    // A product put in the bin, restored hidden, purged only from the bin through the screen's own service
    public function testBin(): void
    {
        $trash = $this->createMock(ProductTrash::class);
        $trash->expects($this->once())->method('purge');
        $tools = $this->tools($trash);

        $this->assertStringContainsString('in the recycle bin', $this->refusal(static fn (): array => $tools->purge(1)));
        $tools->toBin(1);
        $this->assertTrue($this->product->isDeleted());
        $tools->purge(1);
        $this->product->setHidden(false);
        $tools->restore(1);
        $this->assertFalse($this->product->isDeleted());
        $this->assertTrue($this->product->isHidden());
    }

    // A product's related products replaced, never itself
    public function testDetails(): void
    {
        $this->tools()->details(1, brand: 'brand-1', availableAt: '2026-12-24');

        $this->assertSame('brand-1', $this->product->getBrand());
        $this->assertSame('2026-12-24', $this->product->getAvailableAt()?->format('Y-m-d'));
        $this->assertStringContainsString('YYYY-MM-DD', $this->refusal(fn (): array => $this->tools()->details(1, availableAt: 'soon')));
    }

    // The tools of an administrator over the product of the test
    private function tools(?ProductTrash $trash = null): ShopAdminTools
    {
        $repository = $this->createStub(EntityRepository::class);
        $repository->method('findOneBy')->willReturn(new ShopSettings());
        $entityManager = $this->createStub(EntityManagerInterface::class);
        $entityManager->method('find')->willReturnCallback(fn (string $class, mixed $id): ?Product => 1 === $id ? $this->product : null);
        $entityManager->method('getRepository')->willReturn($repository);
        $config = $this->createStub(ConfigServiceInterface::class);
        $config->method('get')->willReturn('ROLE_ADMIN');
        $security = $this->createStub(Security::class);
        $security->method('isGranted')->willReturn(true);
        $validator = $this->createStub(ValidatorInterface::class);
        $validator->method('validate')->willReturn(new ConstraintViolationList());

        return new ShopAdminTools(new ShopMcpAccess($config, $security, $entityManager, new AsciiSlugger(), $validator), $trash ?? $this->createStub(ProductTrash::class), $entityManager);
    }

    // The message of the refusal a call ends on, the test failed when it ends on none
    private function refusal(callable $call): string
    {
        try {
            $call();
        } catch (ToolCallException $exception) {
            return $exception->getMessage();
        }

        $this->fail('The call was not refused.');
    }
}
