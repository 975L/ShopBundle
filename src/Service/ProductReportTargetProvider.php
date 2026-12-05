<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ShopBundle\Service;

use c975L\ConfigBundle\Service\LocalizedUrlGenerator;
use c975L\ShopBundle\Repository\ProductRepository;
use c975L\UiBundle\Contract\ReportTargetProviderInterface;
use c975L\UiBundle\Model\ReportTarget;

use function Symfony\Component\Translation\t;

// Offers the product sheets to visitors' reports under the "shop_product" name the reviews and the wishlist already use, closed until an administrator opens them: a public bundle's every shop may not want them
class ProductReportTargetProvider implements ReportTargetProviderInterface
{
    public function __construct(
        private readonly ProductRepository $productRepository,
        private readonly LocalizedUrlGenerator $localizedUrlGenerator,
    ) {
    }

    public function getReportTypes(): array
    {
        return [ShopFavoriteItemProvider::OWNER_TYPE => t('label.product', [], 'shop')];
    }

    public function isReportedByDefault(string $type): bool
    {
        return false;
    }

    // The product a visitor may see, read by the very rule its wishlist card goes by (hidden, trashed or not out yet answering nothing), a sheet having no steps
    public function resolveReportTarget(string $type, string $key, int $step = 0): ?ReportTarget
    {
        if (ShopFavoriteItemProvider::OWNER_TYPE !== $type || 0 !== $step || 1 !== preg_match('/^[1-9]\d*$/', $key)) {
            return null;
        }

        $product = $this->productRepository->findAvailableByIds([(int) $key])[0] ?? null;
        if (null === $product) {
            return null;
        }

        return new ReportTarget(trim((string) $product->getTitle()), $this->localizedUrlGenerator->path('product_display', ['slug' => $product->getSlug()]));
    }
}
