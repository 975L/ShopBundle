<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ShopBundle\Service;

use c975L\ShopBundle\Entity\Product;
use c975L\ShopBundle\Entity\ProductItem;

interface ProductStateServiceInterface
{
    // What a product's card says of itself, read from its items rather than stored on it.
    /**
     * @return array{badge: ?string, soldOut: bool, availableAt: ?\DateTimeInterface, price: ?int, priceBefore: ?int, discount: ?int, currency: string, singlePrice: bool, formats: string[]}
     *                                                                                                                                                                                        the badge and the formats are translation keys of the "shop" domain, the prices are in cents, the discount is in whole percents
     */
    public function getState(Product $product): array;

    // The currency every price of the shop is shown, published and charged in, upper case
    public function getCurrency(): string;

    // The lowest price of a product's items, in cents, null when it has none.
    public function getLowestPrice(Product $product): ?int;

    // The price a single item was sold for before the current one, in cents, null unless it is above it.
    public function getItemPriceBefore(ProductItem $item): ?int;

    // The discount of a single item in whole percents, null when it is not on offer.
    public function getItemDiscount(ProductItem $item): ?int;

    // Whether an item can be ordered (null quantity unlimited, 0 withdrawn); public since card badge, add button and stock alerts need the same answer
    public function isItemAvailable(ProductItem $item): bool;

    // Sold out (capped and cap reached) rather than withdrawn: the only state offering a back-in-stock subscription, an item set to 0 is not expected back
    public function isItemSoldOut(ProductItem $item): bool;

    // The kind a single item is sold as, as a translation key of the "shop" domain.
    public function getItemFormat(ProductItem $item): string;

    // The file format a single item is downloaded as, written out, null when it carries no file.
    public function getItemFileFormat(ProductItem $item): ?string;
}
