<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ShopBundle\Entity;

use c975L\ShopBundle\Repository\ShopSettingsRepository;
use c975L\UiBundle\Contract\HasBlocksInterface;
use c975L\UiBundle\Contract\TranslatedRowInterface;
use c975L\UiBundle\Entity\Block;
use c975L\UiBundle\Entity\Trait\HasBlocksTrait;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

// Single-row entity holding the blocks of the shop index, which has no entity otherwise
#[ORM\Entity(repositoryClass: ShopSettingsRepository::class)]
#[ORM\Table(name: 'shop_settings')]
class ShopSettings implements \Stringable, HasBlocksInterface, TranslatedRowInterface
{
    use HasBlocksTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    // The shop's own line, said once above everything the blocks compose below it - left empty, the page falls back to the sentence the back-office menu already uses to describe the shop link
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $intro = null;

    // What the shop's index says above its listing - composed in the back-office with UiBundle's kinds, the same way a product sheet and a category page are
    #[ORM\ManyToMany(targetEntity: Block::class, cascade: ['persist', 'remove'])]
    #[ORM\JoinTable(name: 'shop_settings_block')]
    #[ORM\OrderBy(['position' => \SortDirection::Ascending])]
    private Collection $blocks;

    public function __construct()
    {
        $this->blocks = new ArrayCollection();
    }

    // Never read by a visitor, the row having no name of its own: what EasyAdmin writes in its breadcrumb and its flash messages
    public function __toString(): string
    {
        return 'shop';
    }

    // Unmapped translation laid over texts at render so a translated screen cannot save it over the original
    /** @var array<string, string|null>|null */
    private ?array $translated = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getIntro(): ?string
    {
        return $this->translated['intro'] ?? $this->intro;
    }

    public function setIntro(?string $intro): self
    {
        $this->intro = $intro;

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
            'intro' => $this->intro,
            default => null,
        };
    }
}
