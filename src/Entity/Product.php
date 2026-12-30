<?php

/*
 * (c) 2025: 975L <contact@975l.com>
 * (c) 2025: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ShopBundle\Entity;

use c975L\ShopBundle\Repository\ProductRepository;
use c975L\UiBundle\Contract\HasBlocksInterface;
use c975L\UiBundle\Contract\TranslatedRowInterface;
use c975L\UiBundle\Entity\Block;
use c975L\UiBundle\Entity\Trait\CreationTrait;
use c975L\UiBundle\Entity\Trait\HasBlocksTrait;
use c975L\UiBundle\Entity\Trait\ModificationTrait;
use c975L\UiBundle\Entity\Trait\UserTrait;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

#[ORM\Entity(repositoryClass: ProductRepository::class)]
#[ORM\Table(name: 'shop_product')]
#[UniqueEntity('slug')]
class Product implements \Stringable, HasBlocksInterface, TranslatedRowInterface
{
    use HasBlocksTrait;
    use CreationTrait;
    use ModificationTrait;
    use UserTrait;

    private string $type = 'product';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 100)]
    private ?string $title = null;

    #[ORM\Column(length: 100, unique: true)]
    #[Assert\Length(max: 100)]
    private ?string $slug = null;

    // The name another bundle's catalog wrote this row under (see ProductCatalogWriter) - never shown, null on a row made in the shop itself
    #[ORM\Column(length: 100, unique: true, nullable: true)]
    #[Assert\Length(max: 100)]
    private ?string $catalogKey = null;

    // Required on the entity since Trix hides the textarea and a NOT NULL column would 500 on empty submit
    #[ORM\Column(type: Types::TEXT)]
    #[Assert\NotBlank]
    private ?string $description = null;

    // Product maker as Brand node, required by Google Merchant Center, the shop's name for in-house goods
    #[ORM\Column(length: 100, nullable: true)]
    #[Assert\Length(max: 100)]
    private ?string $brand = null;

    // Language the product is written in, null for the site's, used to split the merchant feed
    #[Assert\Length(max: 5)]
    #[ORM\Column(length: 5, nullable: true)]
    private ?string $language = null;

    // Age range as typed ("3-8", "15-") for PeopleAudience, format validated for ProductSnippetBuilder, column length capped
    #[Assert\Length(max: 20)]
    #[Assert\Regex(pattern: '/^\s*\d{1,3}\s*(?:-\s*\d{0,3})?\s*$/', message: 'label.age_invalid')]
    #[ORM\Column(length: 20, nullable: true)]
    private ?string $age = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $availableAt = null;

    #[ORM\Column(nullable: true)]
    private ?int $position = null;

    // Products start hidden (404, absent from listings), column default false keeping existing catalogues online
    #[ORM\Column(type: Types::BOOLEAN, options: ['default' => false])]
    private bool $hidden = true;

    // The recycle bin: a trashed product keeps everything it holds and answers 410 on its own url, for as long as it can still be restored (see ProductCrudController)
    #[ORM\Column(type: Types::BOOLEAN, options: ['default' => false])]
    private bool $isDeleted = false;

    // A model a product is copied from rather than a product: listed apart in the back-office, and hidden for good, so it never reaches the catalogue (see ProductCrudController and ProductDuplicator)
    #[ORM\Column(type: Types::BOOLEAN, options: ['default' => false])]
    private bool $template = false;

    // Words printed on the card front, held on the product as items are the same card at different prices, else null
    #[ORM\Column(length: 100, nullable: true)]
    #[Assert\Length(max: 100)]
    private ?string $giftCardText = null;

    // Whether the code is scratch-hidden, then absent from the page until rubbed off, safe from preview robots
    #[ORM\Column(type: Types::BOOLEAN, options: ['default' => true])]
    private bool $giftCardScratch = true;

    #[ORM\OneToMany(targetEntity: ProductMedia::class, mappedBy: 'product', orphanRemoval: true, cascade: ['persist', 'remove'])]
    #[ORM\OrderBy(['position' => \SortDirection::Ascending])]
    private Collection $medias;

    #[ORM\OneToMany(targetEntity: ProductItem::class, mappedBy: 'product', orphanRemoval: true, cascade: ['persist', 'remove'])]
    #[ORM\OrderBy(['position' => \SortDirection::Ascending])]
    // The rows added in the sheet are checked one by one, an empty one coming back as a form error rather than reaching the database
    #[Assert\Valid]
    private Collection $items;

    #[ORM\ManyToMany(targetEntity: ProductCategory::class, inversedBy: 'products')]
    #[ORM\JoinTable(name: 'shop_product_category_link')]
    private Collection $categories;

    // What the product sheet says beyond its items: a banner, arguments, a gallery, a FAQ - composed in the back-office with UiBundle's kinds rather than in a template of its own
    #[ORM\ManyToMany(targetEntity: Block::class, cascade: ['persist', 'remove'])]
    #[ORM\JoinTable(name: 'shop_product_block')]
    #[ORM\OrderBy(['position' => \SortDirection::Ascending])]
    private Collection $blocks;

    // Editor-picked companions, one-way on purpose and unlike affinity available before any sale
    #[ORM\ManyToMany(targetEntity: self::class)]
    #[ORM\JoinTable(name: 'shop_product_related')]
    #[ORM\OrderBy(['position' => \SortDirection::Ascending])]
    private Collection $relatedProducts;

    public function __construct()
    {
        $this->items = new ArrayCollection();
        $this->medias = new ArrayCollection();
        $this->categories = new ArrayCollection();
        $this->blocks = new ArrayCollection();
        $this->relatedProducts = new ArrayCollection();
    }

    public function __toString(): string
    {
        return (string) $this->title;
    }

    // Unmapped translation laid over texts at render so a translated screen cannot save it over the original
    /** @var array<string, string|null>|null */
    private ?array $translated = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function setType(string $type): static
    {
        $this->type = $type;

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

    public function setSlug(string $slug): static
    {
        $this->slug = $slug;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->translated['description'] ?? $this->description;
    }

    public function setDescription(?string $description): static
    {
        $this->description = $description;

        return $this;
    }

    /**
     * @return Collection<int, ProductMedia>
     */
    public function getMedias(): Collection
    {
        return $this->medias;
    }

    public function addMedia(ProductMedia $media): static
    {
        if (!$this->medias->contains($media)) {
            $this->medias->add($media);
            $media->setProduct($this);
        }

        return $this;
    }

    public function removeMedia(ProductMedia $media): static
    {
        if ($this->medias->removeElement($media)) {
            // set the owning side to null (unless already changed)
            if ($media->getProduct() === $this) {
                $media->setProduct(null);
            }
        }

        return $this;
    }

    public function getAvailableAt(): ?\DateTimeImmutable
    {
        return $this->availableAt;
    }

    // Released if dated no later than today, the single reading shared, like ProductRepository::available() in DQL
    public function isReleased(): bool
    {
        return null === $this->availableAt || $this->availableAt->format('Ymd') <= date('Ymd');
    }

    public function setAvailableAt(?\DateTimeInterface $availableAt): static
    {
        $this->availableAt = null === $availableAt ? null : \DateTimeImmutable::createFromInterface($availableAt);

        return $this;
    }

    public function getPosition(): ?int
    {
        return $this->position;
    }

    public function setPosition(?int $position): self
    {
        // Keeps null, as the listener uses it to place the product at the end of the list
        $this->position = $position;

        return $this;
    }

    public function getGiftCardText(): ?string
    {
        return $this->translated['giftCardText'] ?? $this->giftCardText;
    }

    public function setGiftCardText(?string $giftCardText): static
    {
        $this->giftCardText = null === $giftCardText || '' === trim($giftCardText) ? null : trim($giftCardText);

        return $this;
    }

    public function hasGiftCardScratch(): bool
    {
        return $this->giftCardScratch;
    }

    public function setGiftCardScratch(bool $giftCardScratch): static
    {
        $this->giftCardScratch = $giftCardScratch;

        return $this;
    }

    // Whether this is a gift card, derived from items (ProductItem::isGiftCard()) for back office and shop block
    public function isGiftCard(): bool
    {
        foreach ($this->items as $item) {
            if ($item->isGiftCard()) {
                return true;
            }
        }

        return false;
    }

    public function isHidden(): bool
    {
        return $this->hidden;
    }

    // A template stays hidden whatever its switch says: the form of a template writes that switch like any other
    public function setHidden(bool $hidden): static
    {
        $this->hidden = $hidden || $this->template;

        return $this;
    }

    public function isDeleted(): bool
    {
        return $this->isDeleted;
    }

    // Trashing a product hides it too, the two never disagreeing: a row of the recycle bin is out of the catalogue whatever its own switch said before
    public function setIsDeleted(bool $isDeleted): static
    {
        $this->isDeleted = $isDeleted;

        if ($isDeleted) {
            $this->hidden = true;
        }

        return $this;
    }

    public function isTemplate(): bool
    {
        return $this->template;
    }

    // Making a template hides it, a template having no public page
    public function setTemplate(bool $template): static
    {
        $this->template = $template;

        if ($template) {
            $this->hidden = true;
        }

        return $this;
    }

    /**
     * @return Collection<int, ProductItem>
     */
    public function getItems(): Collection
    {
        return $this->items;
    }

    // Items the shop offers, used by sheet, price, badge and graph, getItems() keeping all for editing and export
    /** @return Collection<int, ProductItem> */
    public function getVisibleItems(): Collection
    {
        return $this->items->filter(static fn (ProductItem $item): bool => !$item->isHidden());
    }

    public function addItem(ProductItem $item): static
    {
        if (!$this->items->contains($item)) {
            $this->items->add($item);
            $item->setProduct($this);
        }

        return $this;
    }

    public function removeItem(ProductItem $item): static
    {
        if ($this->items->removeElement($item)) {
            // set the owning side to null (unless already changed)
            if ($item->getProduct() === $this) {
                $item->setProduct(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, ProductCategory>
     */
    public function getCategories(): Collection
    {
        return $this->categories;
    }

    public function addCategory(ProductCategory $category): static
    {
        if (!$this->categories->contains($category)) {
            $this->categories->add($category);
        }

        return $this;
    }

    public function removeCategory(ProductCategory $category): static
    {
        $this->categories->removeElement($category);

        return $this;
    }

    public function getAge(): ?string
    {
        return $this->age;
    }

    public function setAge(?string $age): static
    {
        $this->age = $age;

        return $this;
    }

    // Rejects reversed age ranges that ProductSnippetBuilder::audience() would drop silently, after the pattern matched
    #[Assert\Callback]
    public function validateAgeRange(ExecutionContextInterface $context): void
    {
        if (1 !== preg_match('/^\s*(\d{1,3})\s*-\s*(\d{1,3})\s*$/', (string) $this->age, $ages)) {
            return;
        }

        if ((int) $ages[2] < (int) $ages[1]) {
            $context->buildViolation('label.age_range_reversed')
                ->atPath('age')
                ->addViolation();
        }
    }

    // New item slugs must be unique in the product (anchor, sku, archive), old duplicates not locking it
    #[Assert\Callback]
    public function validateItemSlugs(ExecutionContextInterface $context): void
    {
        $taken = [];
        foreach ($this->items as $item) {
            if ('' !== (string) $item->getSlug()) {
                $taken[(string) $item->getSlug()] = true;
            }
        }

        foreach ($this->items as $key => $item) {
            $slug = ProductItem::slugFor((string) $item->getTitle());

            // A saved item, or one with no title yet, which its own NotBlank refuses
            if ('' !== (string) $item->getSlug() || '' === $slug) {
                continue;
            }

            if (isset($taken[$slug])) {
                $context->buildViolation('label.item_slug_taken')
                    ->atPath('items[' . $key . '].title')
                    ->addViolation();
            }
            $taken[$slug] = true;
        }
    }

    public function getBrand(): ?string
    {
        return $this->brand;
    }

    public function setBrand(?string $brand): static
    {
        $this->brand = $brand;

        return $this;
    }

    public function getLanguage(): ?string
    {
        return $this->language;
    }

    public function setLanguage(?string $language): static
    {
        $this->language = $language;

        return $this;
    }

    /**
     * @return Collection<int, self>
     */
    public function getRelatedProducts(): Collection
    {
        return $this->relatedProducts;
    }

    public function addRelatedProduct(self $product): static
    {
        // A product going with itself would fill the recommendations of its own sheet with the sheet the visitor is already reading
        if ($product !== $this && !$this->relatedProducts->contains($product)) {
            $this->relatedProducts->add($product);
        }

        return $this;
    }

    public function removeRelatedProduct(self $product): static
    {
        $this->relatedProducts->removeElement($product);

        return $this;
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
            'giftCardText' => $this->giftCardText,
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
