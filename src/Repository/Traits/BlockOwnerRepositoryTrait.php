<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ShopBundle\Repository\Traits;

use c975L\UiBundle\Entity\Block;

// Owners of the given blocks, so ShopBlockEditUrlProvider can point each block back at the screen it was composed on
trait BlockOwnerRepositoryTrait
{
    // One query with EXISTS, fetching each owner's blocks on a separate alias, else a fetch-join would load only the matching blocks for the whole request
    /**
     * @param int[] $blockIds
     *
     * @return list<\c975L\UiBundle\Contract\HasBlocksInterface>
     */
    public function findByBlockIds(array $blockIds): array
    {
        if ([] === $blockIds) {
            return [];
        }

        return $this->createQueryBuilder('o')
            ->select('o, ob')
            ->leftJoin('o.blocks', 'ob')
            ->andWhere('EXISTS (SELECT b.id FROM ' . Block::class . ' b WHERE b MEMBER OF o.blocks AND b.id IN (:blockIds))')
            ->setParameter('blockIds', $blockIds)
            ->getQuery()
            ->getResult()
        ;
    }
}
