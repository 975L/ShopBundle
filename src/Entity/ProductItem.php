<?php

/*
 * (c) 2025: 975L <contact@975l.com>
 * (c) 2025: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ShopBundle\Entity;

use c975L\ShopBundle\Repository\ProductItemRepository;
use c975L\UiBundle\Contract\TranslatedRowInterface;
use c975L\UiBundle\Entity\Trait\CreationTrait;
use c975L\UiBundle\Entity\Trait\ModificationTrait;
use c975L\UiBundle\Entity\Trait\UserTrait;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\String\Slugger\AsciiSlugger;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: ProductItemRepository::class)]
#[ORM\Table(name: 'shop_product_item')]
class ProductItem implements \Stringable, TranslatedRowInterface
{
    use CreationTrait;
    use ModificationTrait;
    use UserTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(nullable: true)]
    private ?int $position = null;

    // Required on the entity and not only on the form: the back-office submits without the browser's own check, and the slug is written off this title when the row is saved (see ProductItemListener)
    #[ORM\Column(length: 50)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 50)]
    private ?string $title = null;

    #[ORM\Column(length: 50)]
    #[Assert\Length(max: 50)]
    private ?string $slug = null;

    // The name another bundle's catalog wrote this row under (see ProductCatalogWriter) - never shown, null on a row made in the shop itself
    #[ORM\Column(length: 100, unique: true, nullable: true)]
    #[Assert\Length(max: 100)]
    private ?string $catalogKey = null;

    // Required on the entity like the title above, and for the same reason: the column is NOT NULL, and a form submitted without it fails as a 500 rather than as a field the back-office can point at
    #[ORM\Column(type: Types::TEXT)]
    #[Assert\NotBlank]
    private ?string $description = null;

    // NotNull and not NotBlank: an item given away costs 0, which the integrity check lists as a free item rather than as an error
    #[ORM\Column]
    #[Assert\NotNull]
    #[Assert\PositiveOrZero]
    private ?int $price = null;

    // Former price struck through, null off offer, ignored by ProductStateService unless above the price
    #[ORM\Column(nullable: true)]
    #[Assert\PositiveOrZero]
    private ?int $priceBefore = null;

    #[ORM\Column(length: 3)]
    #[Assert\Length(max: 3)]
    private string $currency = 'eur';

    // The shop's own reference for this item, published as the offer's sku - the slug stands in for it when it is left empty, which is what the graph did for every item before this column existed
    #[ORM\Column(length: 50, nullable: true)]
    #[Assert\Length(max: 50)]
    private ?string $sku = null;

    // The item's barcode number, 8 to 14 digits - an EAN-13 for a shelf product, an ISBN-13 for a book. Left empty on anything made in-house, which carries none and must not claim one
    #[ORM\Column(length: 14, nullable: true)]
    #[Assert\Length(max: 14)]
    private ?string $gtin = null;

    #[ORM\Column]
    #[Assert\Range(min: 0, max: 100)]
    private float $vat = 0;

    // Stock: null unlimited, unreached cap left to sell, reached cap a temporary shortage, 0 withdrawn
    #[ORM\Column(nullable: true, type: 'smallint')]
    #[Assert\Range(min: 0, max: 32767)]
    private ?int $limitedQuantity = null;

    // Counted by the orders, never typed: the bound is the column's own, which a counter run past would otherwise turn into a database error
    #[ORM\Column(nullable: true, type: 'smallint')]
    #[Assert\Range(min: 0, max: 32767)]
    private ?int $orderedQuantity = null;

    #[ORM\Column(nullable: true)]
    private ?bool $service = null;

    // Hides an item, keeping file and stock, with no recycle bin since it has no url to answer 410
    #[ORM\Column(type: Types::BOOLEAN, options: ['default' => false])]
    private bool $hidden = false;

    // Whether the catalog hid the item when it stopped selling it, so that it shows the item again once it sells it again - an item the editor hid stays hidden
    #[ORM\Column(type: Types::BOOLEAN, options: ['default' => false])]
    private bool $withdrawn = false;

    // What a card bought through this item is worth, in cents, null on everything that is not a gift card - stated here rather than read off the price, a 50 € card being free to sell for 45
    #[ORM\Column(nullable: true)]
    #[Assert\PositiveOrZero]
    private ?int $giftCardValue = null;

    // One of ProductSnippetBuilder::CONDITIONS, or null when the shop does not state it - null publishes nothing rather than claiming the item is new
    #[ORM\Column(length: 16, nullable: true)]
    #[Assert\Length(max: 16)]
    private ?string $itemCondition = null;

    // Packed weight in whole grams, null adding nothing, read by PaymentBundle via WeighableBasketItemProviderInterface
    #[ORM\Column(nullable: true)]
    #[Assert\PositiveOrZero]
    private ?int $weight = null;

    // Unique: a file belongs to one item only, its inverse side being a lazy collection (see ProductItemFile::$productItems)
    #[ORM\ManyToOne(inversedBy: 'productItems', cascade: ['persist', 'remove'])]
    #[ORM\JoinColumn(nullable: true, unique: true)]
    private ?ProductItemFile $file = null;

    // Unique: a media belongs to one item only, its inverse side being a lazy collection (see ProductItemMedia::$productItems)
    #[ORM\ManyToOne(inversedBy: 'productItems', cascade: ['persist', 'remove'])]
    #[ORM\JoinColumn(nullable: true, unique: true)]
    private ?ProductItemMedia $media = null;

    #[ORM\ManyToOne(targetEntity: Product::class, inversedBy: 'items')]
    #[ORM\JoinColumn(nullable: true)]
    private ?Product $product = null;

    // Unmapped translation laid over texts at render so a translated screen cannot save it over the original
    /** @var array<string, string|null>|null */
    private ?array $translated = null;

    public function __toString(): string
    {
        return (string) $this->title;
    }

    public function toArray()
    {
        return get_object_vars($this);
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getPosition(): ?int
    {
        return $this->position;
    }

    public function setPosition(?int $position): self
    {
        // Keeps null, as the listener uses it to place the item at the end of the list
        $this->position = $position;

        return $this;
    }

    public function getWeight(): ?int
    {
        return $this->weight;
    }

    public function setWeight(?int $weight): static
    {
        $this->weight = $weight;

        return $this;
    }

    public function getFile(): ?ProductItemFile
    {
        return $this->file;
    }

    public function setFile(?ProductItemFile $file): static
    {
        $this->file = $file;

        // Keeps the owning side in sync, as getVichMediaPath() walks back to the product through it
        if (null !== $file) {
            $file->setProductItem($this);
        }

        return $this;
    }

    public function getTitle(): ?string
    {
        return $this->translated['title'] ?? $this->title;
    }

    public function setTitle(string $title): static
    {
        $this->title = $title;

        return $this;
    }

    public function getSlug(): ?string
    {
        return $this->slug;
    }

    // The slug an item is given off its title, kept to the column's length - one function for the listener that writes it and the product's check that two items never share one
    public static function slugFor(string $title): string
    {
        return trim(mb_substr(new AsciiSlugger()->slug($title)->lower()->toString(), 0, 50), '-');
    }

    public function setSlug(string $slug): static
    {
        $this->slug = $slug;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->translated['description'] ?? $this->description;
    }

    public function setDescription(string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function getPrice(): ?int
    {
        return $this->price;
    }

    public function setPrice(int $price): static
    {
        $this->price = $price;

        return $this;
    }

    public function getPriceBefore(): ?int
    {
        return $this->priceBefore;
    }

    public function setPriceBefore(?int $priceBefore): static
    {
        $this->priceBefore = $priceBefore;

        return $this;
    }

    public function getCurrency(): ?string
    {
        return $this->currency;
    }

    public function setCurrency(string $currency): static
    {
        $this->currency = $currency;

        return $this;
    }

    public function getSku(): ?string
    {
        return $this->sku;
    }

    public function setSku(?string $sku): static
    {
        $this->sku = $sku;

        return $this;
    }

    public function getGtin(): ?string
    {
        return $this->gtin;
    }

    public function setGtin(?string $gtin): static
    {
        $this->gtin = $gtin;

        return $this;
    }

    public function getVat(): ?float
    {
        return $this->vat;
    }

    public function setVat(float $vat): static
    {
        $this->vat = $vat;

        return $this;
    }

    public function getLimitedQuantity(): ?int
    {
        return $this->limitedQuantity;
    }

    public function setLimitedQuantity(?int $limitedQuantity): static
    {
        $this->limitedQuantity = $limitedQuantity;

        return $this;
    }

    public function getOrderedQuantity(): ?int
    {
        return $this->orderedQuantity;
    }

    public function setOrderedQuantity(?int $orderedQuantity): static
    {
        $this->orderedQuantity = $orderedQuantity;

        return $this;
    }

    public function isService(): ?bool
    {
        return $this->service;
    }

    public function setService(?bool $service): static
    {
        $this->service = $service;

        return $this;
    }

    public function isHidden(): bool
    {
        return $this->hidden;
    }

    // Showing or hiding the item by hand makes its visibility the editor's again, so that the catalog no longer shows it on its own
    public function setHidden(bool $hidden): static
    {
        if ($hidden !== $this->hidden) {
            $this->withdrawn = false;
        }
        $this->hidden = $hidden;

        return $this;
    }

    public function isWithdrawn(): bool
    {
        return $this->withdrawn;
    }

    public function setWithdrawn(bool $withdrawn): static
    {
        $this->withdrawn = $withdrawn;

        return $this;
    }

    public function getItemCondition(): ?string
    {
        return $this->itemCondition;
    }

    public function setItemCondition(?string $itemCondition): static
    {
        $this->itemCondition = $itemCondition;

        return $this;
    }

    public function getMedia(): ?ProductItemMedia
    {
        return $this->media;
    }

    public function setMedia(?ProductItemMedia $media): static
    {
        $this->media = $media;

        // Keeps the owning side in sync, as getVichMediaPath() walks back to the product through it
        if (null !== $media) {
            $media->setProductItem($this);
        }

        return $this;
    }

    public function getProduct(): ?Product
    {
        return $this->product;
    }

    public function setProduct(?Product $product): static
    {
        $this->product = $product;

        return $this;
    }

    public function getGiftCardValue(): ?int
    {
        return $this->giftCardValue;
    }

    public function setGiftCardValue(?int $giftCardValue): static
    {
        $this->giftCardValue = null === $giftCardValue || $giftCardValue <= 0 ? null : $giftCardValue;

        return $this;
    }

    // What tells the checkout this item is money bought in advance rather than something to deliver (see Basket::CONTENT_FLAG_GIFT_CARD)
    public function isGiftCard(): bool
    {
        return null !== $this->giftCardValue && $this->giftCardValue > 0;
    }

    // Lays translated texts over written ones for one front render, only ShopTranslator calling it
    /** @param array<string, string|null> $values field => value */
    public function setTranslated(array $values): void
    {
        $this->translated = $values;
    }

    // The row's own text whatever the language, offered for translation and used to detect untouched fields
    public function getUntranslated(string $field): ?string
    {
        return match ($field) {
            'title' => $this->title,
            'description' => $this->description,
            default => null,
        };
    }

    public function getCatalogKey(): ?string
    {
        return $this->catalogKey;
    }

    public function setCatalogKey(?string $catalogKey): static
    {
        $this->catalogKey = $catalogKey;

        return $this;
    }
}
