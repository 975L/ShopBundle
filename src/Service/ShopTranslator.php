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
use c975L\ShopBundle\Entity\ProductCategory;
use c975L\ShopBundle\Entity\ProductItem;
use c975L\ShopBundle\Entity\ShopSettings;
use c975L\UiBundle\Contract\TranslatedRowInterface;
use c975L\UiBundle\Service\AbstractRowTranslator;

// What this shop says in another language - the words an editor typed on a product, a category, an item and the shop's own line: one row in every language, its translations living beside it rather than in a second thing to sell (see SiteBundle's PageTranslator), and only what a visitor reads, a slug, an SKU, a GTIN, a brand and the invoice being left out. A site declaring a single language never reads any of this, ContentTranslator short-circuiting on isActive()
class ShopTranslator extends AbstractRowTranslator
{
    // The vocabulary this bundle's rows are named with, the way Page and Block name theirs - a plain string, no foreign key ever pointing at it (see UiBundle's Translation)
    public const string OWNER_PRODUCT = 'shop_product';

    public const string OWNER_CATEGORY = 'shop_category';

    public const string OWNER_ITEM = 'shop_item';

    public const string OWNER_SETTINGS = 'shop_settings';

    // What a translation may cover of a product: its name, its description, and the line printed on the gift card it is bought as
    public const array PRODUCT_FIELDS = ['title', 'description', 'giftCardText'];

    public const array CATEGORY_FIELDS = ['name', 'description'];

    // A variant carries its own name and description - "Large, blue" is read beside the product's, not instead of it
    public const array ITEM_FIELDS = ['title', 'description'];

    // The shop's own line above the listing, the only prose the settings row holds that a visitor reads
    public const array SETTINGS_FIELDS = ['intro'];

    // The owner type this row's translations are filed under
    public function owner(TranslatedRowInterface $row): string
    {
        return match (true) {
            $row instanceof Product => self::OWNER_PRODUCT,
            $row instanceof ProductCategory => self::OWNER_CATEGORY,
            $row instanceof ProductItem => self::OWNER_ITEM,
            $row instanceof ShopSettings => self::OWNER_SETTINGS,
            default => throw new \InvalidArgumentException(\sprintf('"%s" is not translated by this bundle.', $row::class)),
        };
    }

    // The texts of this row a visitor reads, its name first
    /** @return list<string> */
    public function fields(TranslatedRowInterface $row): array
    {
        return match (true) {
            $row instanceof Product => self::PRODUCT_FIELDS,
            $row instanceof ProductCategory => self::CATEGORY_FIELDS,
            $row instanceof ProductItem => self::ITEM_FIELDS,
            $row instanceof ShopSettings => self::SETTINGS_FIELDS,
            default => throw new \InvalidArgumentException(\sprintf('"%s" is not translated by this bundle.', $row::class)),
        };
    }
}
