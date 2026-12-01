<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ShopBundle\Service;

use c975L\ConfigBundle\Entity\Redirect;
use c975L\ConfigBundle\Repository\RedirectRepository;
use c975L\ShopBundle\Entity\Product;
use c975L\UiBundle\Repository\FavoriteRepository;
use c975L\UiBundle\Repository\RatingRepository;
use c975L\UiBundle\Repository\ReviewRepository;
use Doctrine\ORM\EntityManagerInterface;

// A product removed for good from the recycle bin, shared by its screen and the MCP tools: its url left answering 410, and what hangs off it without a relation dropped with it
class ProductTrash
{
    public function __construct(
        private readonly FavoriteRepository $favoriteRepository,
        private readonly RatingRepository $ratingRepository,
        private readonly RedirectRepository $redirectRepository,
        private readonly ReviewRepository $reviewRepository,
    ) {
    }

    // The product removed with its pictures and files, its ratings, wishlists and reviews dropped: one still in the bin can be restored and finds them where it left them
    public function purge(EntityManagerInterface $entityManager, Product $product): void
    {
        $this->writeGoneRedirect($entityManager, $product);
        $this->ratingRepository->deleteForOwner('shop_product', (int) $product->getId());
        $this->favoriteRepository->deleteForOwner('shop_product', (int) $product->getId());
        $this->reviewRepository->deleteForOwner('shop_product', (int) $product->getId());

        $entityManager->remove($product);
        $entityManager->flush();
    }

    // A "gone" Redirect keeps answering 410 once the row is gone, which a search engine acts on faster than a 404; redirects pointing at the url turned into "gone" rows too, a path an admin already covered left alone
    private function writeGoneRedirect(EntityManagerInterface $entityManager, Product $product): void
    {
        $fromPath = ProductUpdater::PRODUCT_PATH . $product->getSlug();

        foreach ($this->redirectRepository->findByToUrl($fromPath) as $redirect) {
            $redirect->setGone(true)->setToUrl(null);
        }

        if (null === $this->redirectRepository->findOneByFromPath($fromPath)) {
            $entityManager->persist(new Redirect()->setFromPath($fromPath)->setGone(true));
        }
    }
}
