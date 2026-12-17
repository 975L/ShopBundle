<?php

/*
 * (c) 2025: 975L <contact@975l.com>
 * (c) 2025: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ShopBundle\Entity;

use c975L\UiBundle\Contract\VichImageResizableInterface;
use c975L\UiBundle\Contract\VichMediaNamableInterface;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\HttpFoundation\File\File;
use Vich\UploaderBundle\Mapping\Attribute as Vich;

#[ORM\Entity]
#[Vich\Uploadable]
class ProductItemMedia extends Media implements VichImageResizableInterface, VichMediaNamableInterface
{
    #[Vich\UploadableField(mapping: 'block_media', fileNameProperty: 'name', size: 'size')]
    protected ?File $file = null;

    // The item this media belongs to: a collection holding one at most, the unique column of ProductItem::$media seeing to it, because an inverse one-to-one cannot be lazy and would cost a query for every media hydrated - read through getProductItem()
    /** @var Collection<int, ProductItem> */
    #[ORM\OneToMany(targetEntity: ProductItem::class, mappedBy: 'media', cascade: ['persist', 'remove'])]
    private Collection $productItems;

    public function __construct()
    {
        $this->productItems = new ArrayCollection();
    }

    // The one row the collection holds, read only when asked for
    public function getProductItem(): ?ProductItem
    {
        $owner = $this->productItems->first();

        return $owner instanceof ProductItem ? $owner : null;
    }

    public function setProductItem(?ProductItem $productItem): static
    {
        $this->productItems->clear();
        if (null !== $productItem) {
            $this->productItems->add($productItem);
        }

        return $this;
    }

    public function getImageWidth(): int
    {
        return 300;
    }

    public function getVichMediaPath(): string
    {
        return 'medias/shop/items/' . $this->getProductItem()->getProduct()->getSlug() . '-' . $this->getProductItem()->getSlug();
    }
}
