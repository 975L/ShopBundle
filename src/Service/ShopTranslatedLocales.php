<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ShopBundle\Service;

use c975L\ConfigBundle\Service\SiteLocales;
use c975L\ShopBundle\Entity\Product;
use c975L\ShopBundle\Entity\ProductCategory;

// Which languages each shop screen really says something in, gating every localised url (LocalizedRouteNegotiator), in this one file
class ShopTranslatedLocales
{
    public function __construct(private readonly SiteLocales $siteLocales)
    {
    }

    // The index says the same thing in every language the site declares: everything on it but the products' own names is the bundle's own interface, which ships as a catalogue per language
    /** @return list<string> */
    public function forShop(): array
    {
        return $this->siteLocales->all();
    }

    // Product sheets answer in every declared language, translated or not; ShopTranslator::translatedLocales() tells what hreflang may name
    /** @return list<string> */
    public function forProduct(Product $product): array
    {
        return $this->siteLocales->all();
    }

    /** @return list<string> */
    public function forCategory(ProductCategory $category): array
    {
        return $this->siteLocales->all();
    }
}
