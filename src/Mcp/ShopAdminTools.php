<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ShopBundle\Mcp;

use c975L\ConfigBundle\Mcp\McpTool;
use c975L\ShopBundle\Entity\Product;
use c975L\ShopBundle\Entity\ProductItem;
use c975L\ShopBundle\Entity\ShopSettings;
use c975L\ShopBundle\Service\ProductTrash;
use Doctrine\ORM\EntityManagerInterface;
use Mcp\Server\Exception\ToolCallException;

// The rest of the catalog's screens, an administrator's like every one of them: a product's items with their prices and stock, its sheet beyond its texts, shown or hidden, the recycle bin, and the shop page's intro
class ShopAdminTools
{
    // The fields of an item an agent writes
    private const array ITEM_TEXTS = ['title', 'description', 'currency', 'sku', 'gtin', 'itemCondition'];

    private const array ITEM_NUMBERS = ['price', 'priceBefore', 'limitedQuantity', 'giftCardValue', 'weight', 'position'];

    private const array ITEM_SWITCHES = ['service', 'hidden'];

    public function __construct(
        private readonly ShopMcpAccess $access,
        private readonly ProductTrash $trash,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    /** @return iterable<McpTool> */
    public function getMcpTools(): iterable
    {
        yield new McpTool('shop_items', 'Product items', 'The items a product is sold through, each with its title, price and price before in cents, currency, VAT, stock left, weight, references and whether it is hidden.', $this->items(...));
        yield new McpTool('shop_item_save', 'Save an item', 'Adds an item to a product or changes only the fields given of one: title, description, price, priceBefore (cents), currency, vat, sku, gtin, limitedQuantity (0 for none), giftCardValue, itemCondition, weight (grams), position, service, hidden.', $this->saveItem(...), true);
        yield new McpTool('shop_item_delete', 'Delete an item', 'Deletes an item of a product, its file and picture with it.', $this->deleteItem(...), true, true);
        yield new McpTool('shop_details_edit', 'Write a product sheet', 'Changes only the brand, language, age, release day (YYYY-MM-DD, empty for none), gift card text and scratch, or related products (ids, replacing the others) given of a product.', $this->details(...), true);
        yield new McpTool('shop_visibility', 'Show or hide a product', 'Shows a product on the site or hides it, a product with no item on sale refused.', $this->visibility(...), true);
        yield new McpTool('shop_trashed', 'Recycle bin', 'The products in the recycle bin.', $this->trashed(...));
        yield new McpTool('shop_trash', 'Put in the bin', 'Puts a product in the recycle bin, its page answering 410 until restored.', $this->toBin(...), true, true);
        yield new McpTool('shop_restore', 'Restore', 'Brings a product of the recycle bin back, hidden, to be read once before it is shown again.', $this->restore(...), true);
        yield new McpTool('shop_purge', 'Delete for good', 'Removes a product of the recycle bin for good with its pictures, files, ratings, wishlists and reviews, its url answering 410 for good.', $this->purge(...), true, true);
        yield new McpTool('shop_settings', 'Shop page', 'The intro of the shop page.', $this->settings(...));
        yield new McpTool('shop_settings_edit', 'Write the shop page', 'Writes the intro of the shop page, plain text, empty to clear it.', $this->editSettings(...), true);
    }

    // The items of a product
    /**
     * @param int $product id of the product
     *
     * @return list<array<string, mixed>>
     */
    public function items(int $product): array
    {
        return array_values(array_map(self::item(...), $this->product($product)->getItems()->toArray()));
    }

    // An item added to a product or the one named changed in the fields given only
    /**
     * @param int                  $product id of the product
     * @param ?int                 $item    id of the item changed, none to add one
     * @param array<string, mixed> $fields  among the fields shop_items gives
     *
     * @return array<string, mixed>
     */
    public function saveItem(int $product, ?int $item = null, array $fields = []): array
    {
        $found = $this->product($product);
        $known = [...self::ITEM_TEXTS, ...self::ITEM_NUMBERS, 'vat', ...self::ITEM_SWITCHES];
        if ([] !== array_diff(array_keys($fields), $known)) {
            throw new ToolCallException(sprintf('The fields are among %s.', implode(', ', $known)));
        }
        $row = null === $item ? $this->newItem($found, $fields) : $this->itemOf($found, $item);
        self::fill($row, $fields);
        $this->access->validate($row, null !== $row->getId());
        $this->entityManager->flush();

        return self::item($row);
    }

    // An item of a product deleted
    /**
     * @param int $product id of the product
     * @param int $item    id of the item
     *
     * @return array{id: int}
     */
    public function deleteItem(int $product, int $item): array
    {
        $found = $this->product($product);
        $found->removeItem($this->itemOf($found, $item));
        $this->entityManager->flush();

        return ['id' => $item];
    }

    // A product's sheet beyond its texts, only what is given
    /**
     * @param int        $product         id of the product
     * @param ?string    $brand           its brand
     * @param ?string    $language        the language it is in
     * @param ?string    $age             the age it is for
     * @param ?string    $availableAt     the day it comes out, YYYY-MM-DD, empty for none
     * @param ?string    $giftCardText    the text printed on a gift card it issues
     * @param ?bool      $giftCardScratch whether that card's code is hidden under a scratch panel
     * @param ?list<int> $related         ids of the products shown beside it, replacing the others
     *
     * @return array{id: ?int}
     */
    public function details(int $product, ?string $brand = null, ?string $language = null, ?string $age = null, ?string $availableAt = null, ?string $giftCardText = null, ?bool $giftCardScratch = null, ?array $related = null): array
    {
        $found = $this->product($product);
        $found->setBrand($brand ?? $found->getBrand())->setLanguage($language ?? $found->getLanguage())->setAge($age ?? $found->getAge());
        if (null !== $availableAt) {
            $found->setAvailableAt($this->day($availableAt));
        }
        $found->setGiftCardText($giftCardText ?? $found->getGiftCardText())->setGiftCardScratch($giftCardScratch ?? $found->hasGiftCardScratch());
        if (null !== $related) {
            $this->relate($found, $related);
        }
        $this->access->validate($found, true);
        $this->entityManager->flush();

        return ['id' => $found->getId()];
    }

    // A product shown or hidden, one with no item on sale kept hidden
    /**
     * @param int  $product id of the product
     * @param bool $hidden  true to hide it, false to show it
     *
     * @return array{id: ?int, hidden: bool}
     */
    public function visibility(int $product, bool $hidden): array
    {
        $found = $this->product($product);
        if (!$hidden && [] === array_filter($found->getItems()->toArray(), static fn (ProductItem $item): bool => !$item->isHidden())) {
            throw new ToolCallException('A product with no item on sale stays hidden: save an item first.');
        }
        $found->setHidden($hidden);
        $this->entityManager->flush();

        return ['id' => $found->getId(), 'hidden' => $found->isHidden()];
    }

    // The products in the recycle bin
    /** @return list<array{id: ?int, title: ?string}> */
    public function trashed(): array
    {
        $this->access->guard();

        return array_map(static fn (Product $product): array => ['id' => $product->getId(), 'title' => $product->getTitle()], $this->entityManager->getRepository(Product::class)->findBy(['isDeleted' => true, 'template' => false], ['modification' => 'DESC']));
    }

    // A product put in the recycle bin
    /**
     * @param int $product id of the product
     *
     * @return array{id: int}
     */
    public function toBin(int $product): array
    {
        $this->product($product)->setIsDeleted(true);
        $this->entityManager->flush();

        return ['id' => $product];
    }

    // A product of the bin brought back hidden
    /**
     * @param int $product id of the product in the bin
     *
     * @return array{id: int}
     */
    public function restore(int $product): array
    {
        $this->product($product, true)->setIsDeleted(false)->setHidden(true);
        $this->entityManager->flush();

        return ['id' => $product];
    }

    // A product of the bin removed for good, through the screen's own service
    /**
     * @param int $product id of the product in the bin
     *
     * @return array{id: int}
     */
    public function purge(int $product): array
    {
        $this->trash->purge($this->entityManager, $this->product($product, true));

        return ['id' => $product];
    }

    // The intro of the shop page
    /** @return array{intro: ?string} */
    public function settings(): array
    {
        $this->access->guard();

        return ['intro' => $this->shopSettings()->getIntro()];
    }

    // The intro of the shop page written
    /**
     * @param string $intro the intro, plain text, empty to clear it
     *
     * @return array{intro: ?string}
     */
    public function editSettings(string $intro): array
    {
        $this->access->guard();
        $settings = $this->shopSettings()->setIntro('' === trim($intro) ? null : trim($intro));
        $this->access->validate($settings, null !== $settings->getId());
        if (null === $settings->getId()) {
            $this->entityManager->persist($settings);
        }
        $this->entityManager->flush();

        return ['intro' => $settings->getIntro()];
    }

    // A product by its id, in the bin or out of it as asked, for an administrator, a template answering as unknown as shop_get does
    private function product(int $id, bool $trashed = false): Product
    {
        $this->access->guard();
        $product = $this->entityManager->find(Product::class, $id);
        if (!$product instanceof Product || $product->isTemplate() || $product->isDeleted() !== $trashed) {
            throw new ToolCallException(sprintf('No product %d%s.', $id, $trashed ? ' in the recycle bin' : ''));
        }

        return $product;
    }

    // An item of this very product
    private function itemOf(Product $product, int $id): ProductItem
    {
        foreach ($product->getItems() as $item) {
            if ($item->getId() === $id) {
                return $item;
            }
        }

        throw new ToolCallException(sprintf('The product has no item %d.', $id));
    }

    // A new item of the product, which takes its title and price
    /** @param array<string, mixed> $fields */
    private function newItem(Product $product, array $fields): ProductItem
    {
        if (!isset($fields['title'], $fields['price'])) {
            throw new ToolCallException('A new item takes its title and its price.');
        }
        $item = new ProductItem()->setSlug('item')->setDescription('');
        $product->addItem($item);
        $this->entityManager->persist($item);

        return $item;
    }

    // The fields given set on the item
    /** @param array<string, mixed> $fields */
    private static function fill(ProductItem $item, array $fields): void
    {
        $setters = [
            'title' => $item->setTitle(...), 'description' => $item->setDescription(...), 'currency' => $item->setCurrency(...),
            'sku' => $item->setSku(...), 'gtin' => $item->setGtin(...), 'itemCondition' => $item->setItemCondition(...),
            'price' => $item->setPrice(...), 'priceBefore' => $item->setPriceBefore(...), 'limitedQuantity' => $item->setLimitedQuantity(...),
            'giftCardValue' => $item->setGiftCardValue(...), 'weight' => $item->setWeight(...), 'position' => $item->setPosition(...),
            'vat' => $item->setVat(...), 'service' => $item->setService(...), 'hidden' => $item->setHidden(...),
        ];
        foreach ($fields as $key => $value) {
            $setters[$key](self::typed($key, $value));
        }
    }

    // A value an agent typed, of the type its field takes
    private static function typed(string $key, mixed $value): string | int | float | bool
    {
        return match (true) {
            \in_array($key, self::ITEM_NUMBERS, true) => filter_var($value, \FILTER_VALIDATE_INT, \FILTER_NULL_ON_FAILURE) ?? throw new ToolCallException(sprintf('The %s is a whole number.', $key)),
            'vat' === $key => is_numeric($value) ? (float) $value : throw new ToolCallException('The vat is a number.'),
            \in_array($key, self::ITEM_SWITCHES, true) => filter_var($value, \FILTER_VALIDATE_BOOLEAN, \FILTER_NULL_ON_FAILURE) ?? throw new ToolCallException(sprintf('The %s is true or false.', $key)),
            default => \is_scalar($value) ? trim((string) $value) : '',
        };
    }

    // The products shown beside one replaced by those given
    /** @param list<int> $related */
    private function relate(Product $product, array $related): void
    {
        foreach ($product->getRelatedProducts()->toArray() as $other) {
            $product->removeRelatedProduct($other);
        }
        foreach (array_unique($related) as $id) {
            if ($id !== $product->getId()) {
                $product->addRelatedProduct($this->product((int) $id));
            }
        }
    }

    // A day typed by the agent, YYYY-MM-DD, null when empty
    private function day(string $day): ?\DateTimeImmutable
    {
        if ('' === trim($day)) {
            return null;
        }
        $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', trim($day));
        if (false === $parsed || $parsed->format('Y-m-d') !== trim($day)) {
            throw new ToolCallException('The day is written YYYY-MM-DD.');
        }

        return $parsed;
    }

    // The single row of the shop page's settings, a new one when none is saved yet
    private function shopSettings(): ShopSettings
    {
        return $this->entityManager->getRepository(ShopSettings::class)->findOneBy([]) ?? new ShopSettings();
    }

    // An item as the tools give it
    /** @return array<string, mixed> */
    private static function item(ProductItem $item): array
    {
        return ['id' => $item->getId(), 'title' => $item->getTitle(), 'description' => $item->getDescription(), 'price' => $item->getPrice(), 'priceBefore' => $item->getPriceBefore(), 'currency' => $item->getCurrency(), 'vat' => $item->getVat(), 'sku' => $item->getSku(), 'gtin' => $item->getGtin(), 'limitedQuantity' => $item->getLimitedQuantity(), 'ordered' => $item->getOrderedQuantity(), 'giftCardValue' => $item->getGiftCardValue(), 'itemCondition' => $item->getItemCondition(), 'weight' => $item->getWeight(), 'position' => $item->getPosition(), 'service' => $item->isService(), 'hidden' => $item->isHidden()];
    }
}
