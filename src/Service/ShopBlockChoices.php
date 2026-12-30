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
use c975L\ShopBundle\Repository\ProductCategoryRepository;
use c975L\ShopBundle\Repository\ProductRepository;
use Symfony\Contracts\Service\ResetInterface;

// The two lists block forms pick from, storing the slug rather than id so blocks survive export/import to another site
class ShopBlockChoices implements ResetInterface
{
    /** @var ?array<string, string> */
    private ?array $products = null;

    /** @var ?array<string, string> */
    private ?array $categories = null;

    public function __construct(
        private readonly ProductRepository $productRepository,
        private readonly ProductCategoryRepository $categoryRepository,
    ) {
    }

    // Read once per request: EasyAdmin renders one embedded form per block, so a sheet holding ten of them would otherwise run the same query ten times
    /**
     * @return array<string, string>
     */
    public function products(): array
    {
        return $this->products ??= $this->choices(
            $this->productRepository->findNotDeleted(),
            static fn (Product $product): string => (string) $product->getTitle(),
            static fn (Product $product): string => (string) $product->getSlug(),
        );
    }

    /**
     * @return array<string, string>
     */
    public function categories(): array
    {
        return $this->categories ??= $this->choices(
            $this->categoryRepository->findAll(),
            static fn (ProductCategory $category): string => (string) $category->getName(),
            static fn (ProductCategory $category): string => (string) $category->getSlug(),
        );
    }

    // Choices are keyed by label, so duplicated titles are disambiguated by slug to avoid one silently dropping the other
    /**
     * @param iterable<object> $rows
     *
     * @return array<string, string>
     */
    private function choices(iterable $rows, callable $label, callable $slug): array
    {
        $rows = is_array($rows) ? $rows : iterator_to_array($rows);
        $counts = array_count_values(array_map($label, $rows));

        $choices = [];
        foreach ($rows as $row) {
            $title = $label($row);
            $key = $counts[$title] > 1 ? $title . ' (' . $slug($row) . ')' : $title;
            $choices[$key] = $slug($row);
        }

        return $choices;
    }

    // The lists only ever describe the screen being rendered - dropped between two requests so a worker runtime (FrankenPHP, RoadRunner...) doesn't offer the next one the catalog of the previous
    public function reset(): void
    {
        $this->products = null;
        $this->categories = null;
    }
}
