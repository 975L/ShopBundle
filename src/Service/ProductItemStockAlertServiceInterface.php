<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ShopBundle\Service;

use c975L\ShopBundle\Entity\ProductItem;
use c975L\ShopBundle\Entity\ProductItemStockAlert;

interface ProductItemStockAlertServiceInterface
{
    // Adds an address to an item's waiting list, false for items nobody can await (in stock or withdrawn); resubscribing revives the existing row
    public function subscribe(ProductItem $productItem, string $email, string $locale): bool;

    // Takes one subscription off the list, by the token its alert e-mail carried.
    public function unsubscribe(ProductItemStockAlert $stockAlert): void;

    // Notifies the next batch of subscribers of a restocked item and returns the count, bounded so a best-seller cannot tie up the mailer
    public function notifyPending(int $limit): int;

    // How many subscriptions are still waiting to be told, whatever the state of their item.
    public function countPending(): int;
}
