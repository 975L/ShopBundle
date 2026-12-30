<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ShopBundle\Service;

use c975L\PaymentBundle\Contract\BasketDownloadProviderInterface;
use c975L\PaymentBundle\Entity\Basket;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

// Returns a paid basket's files from PaymentBundle's customer area with the same links and lifetime as the email; ownership and payment already checked
class ProductBasketDownloadProvider implements BasketDownloadProviderInterface
{
    public function __construct(
        private readonly ProductItemDownloadServiceInterface $itemDownloadService,
        private readonly UrlGeneratorInterface $urlGenerator,
    ) {
    }

    public function getDownloads(Basket $basket): array
    {
        $fileItems = $this->itemDownloadService->getFileItems($basket->getItems());
        if ([] === $fileItems) {
            return [];
        }

        $live = $this->itemDownloadService->liveByItem((int) $basket->getId());
        $downloads = [];

        foreach ($fileItems as $id => $fileItem) {
            // Only copies already made at delivery, never fresh ones, so links expire as the email promises (see ProductItemDownloadMessageHandler)
            $download = $live[$id] ?? null;
            if (null === $download) {
                continue;
            }

            $downloads[] = [
                'title' => $fileItem['title'],
                'url' => $this->urlGenerator->generate('shop_download', ['token' => $download->getToken()]),
                'size' => $fileItem['size'],
                'expiresAt' => $download->getExpiresAt(),
            ];
        }

        return $downloads;
    }
}
