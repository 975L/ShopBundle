<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ShopBundle\Tests\Entity;

use c975L\ShopBundle\Entity\ProductItem;
use PHPUnit\Framework\TestCase;

// An item the catalog set aside comes back on its own only as long as the editor has not taken its visibility in hand
class ProductItemTest extends TestCase
{
    // Shown by hand then hidden again, the item stays the editor's: the catalog selling it again must not show it
    public function testAnItemShownOrHiddenByHandIsNoLongerWithdrawn(): void
    {
        $item = new ProductItem()->setHidden(true)->setWithdrawn(true);

        $item->setHidden(false);
        $this->assertFalse($item->isWithdrawn());

        $item->setHidden(true);
        $this->assertFalse($item->isWithdrawn());
    }

    // A form saving the item with its visibility unchanged leaves the catalog's mark where it is
    public function testAnUnchangedVisibilityKeepsTheItemWithdrawn(): void
    {
        $item = new ProductItem()->setHidden(true)->setWithdrawn(true);

        $item->setHidden(true);

        $this->assertTrue($item->isWithdrawn());
    }
}
