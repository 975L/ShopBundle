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
use c975L\ShopBundle\Entity\ProductMedia;
use c975L\UiBundle\Service\ImageDimensionsReader;
use Symfony\Component\Asset\Packages;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\UrlHelper;

// Absolute urls of a product's largest kept pictures for the merchant feed, item pictures being too small for Merchant Center's 500 x 500 minimum
class ProductImageUrlResolver
{
    public function __construct(
        private readonly Packages $packages,
        private readonly UrlHelper $urlHelper,
        private readonly ImageDimensionsReader $imageDimensionsReader,
        #[Autowire(param: 'kernel.project_dir')]
        private readonly string $projectDir,
    ) {
    }

    // The product's first picture, the one its sheet shares (see ShopBlockExtension::getSheetData())
    public function forProduct(Product $product): ?string
    {
        return $this->allForProduct($product)[0] ?? null;
    }

    // Every picture of the product in its gallery order, a media without a file left out
    /** @return list<string> */
    public function allForProduct(Product $product): array
    {
        $urls = [];
        foreach ($product->getMedias() as $media) {
            $name = $this->largestFilename($media);
            if (null !== $name) {
                $urls[] = $this->urlHelper->getAbsoluteUrl($this->packages->getUrl($name));
            }
        }

        return $urls;
    }

    // The "-highres.webp" sibling UiBundle saves, if on disk and wider, else the stored file (older uploads have none)
    private function largestFilename(ProductMedia $media): ?string
    {
        $name = $media->getName();
        if (null === $name) {
            return null;
        }

        $highres = preg_replace('/\.[^.\/]+$/', '', $name) . '-highres.webp';
        $dimensions = $this->imageDimensionsReader->read($this->projectDir . '/public/' . ltrim($highres, '/'));

        return null !== $dimensions && $dimensions['width'] > $media->getImageWidth() ? $highres : $name;
    }
}
