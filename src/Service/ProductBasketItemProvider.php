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
use c975L\PaymentBundle\Contract\BasketItemProviderInterface;
use c975L\PaymentBundle\Contract\CatalogueBasketItemProviderInterface;
use c975L\PaymentBundle\Contract\GiftCardDesign;
use c975L\PaymentBundle\Contract\RefundableBasketItemProviderInterface;
use c975L\PaymentBundle\Contract\ShippingBasketItemProviderInterface;
use c975L\PaymentBundle\Contract\WeighableBasketItemProviderInterface;
use c975L\PaymentBundle\Entity\Basket;
use c975L\PaymentBundle\Service\GiftCardService;
use c975L\PaymentBundle\Service\VatCalculator;
use c975L\ShopBundle\Message\ProductItemDownloadMessage;
use c975L\ShopBundle\Repository\ProductItemDownloadRepository;
use c975L\ShopBundle\Repository\ProductItemRepository;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

// Plugs product items into PaymentBundle's Basket/checkout engine (see BasketItemProviderInterface)
class ProductBasketItemProvider implements BasketItemProviderInterface, CatalogueBasketItemProviderInterface, RefundableBasketItemProviderInterface, ShippingBasketItemProviderInterface, WeighableBasketItemProviderInterface
{
    public function __construct(
        private readonly ProductItemServiceInterface $productItemService,
        private readonly MessageBusInterface $messageBus,
        private readonly GiftCardService $giftCardService,
        private readonly TranslatorInterface $translator,
        private readonly LocalizedUrlGenerator $localizedUrlGenerator,
        private readonly ProductItemRepository $productItemRepository,
        private readonly LoggerInterface $logger,
        private readonly ProductItemDownloadRepository $productItemDownloadRepository,
    ) {
    }

    public function getKind(): string
    {
        return 'product';
    }

    // Where the basket sends a customer back to - the products themselves rather than the top of the shop page, which the button is clicked to get past (see CatalogueBasketItemProviderInterface)
    public function getCatalogueUrl(): ?string
    {
        return $this->localizedUrlGenerator->path('shop_index') . '#products';
    }

    public function findItem(int | string $id): ?object
    {
        return $this->productItemService->findOneById((int) $id);
    }

    public function validateAddition(object $item, int $quantity): ?string
    {
        // A removal never needs stock, so it must not be blocked by an exhausted item
        if ($quantity <= 0) {
            return null;
        }

        // The sheet of a hidden or of a trashed product answers 404 or 410, but its items keep the ids an old page or a stale basket still carries: nothing is bought of a product the shop is not standing behind
        $product = $item->getProduct();
        if (null === $product || $product->isHidden() || $product->isDeleted()) {
            return $this->translator->trans('label.unavailable', [], 'shop');
        }

        // Same reasoning one level down: an item set aside has left the sheet, but an open page or a basket filled before it did still carries its id
        if ($item->isHidden()) {
            return $this->translator->trans('label.unavailable', [], 'shop');
        }

        // The sheet hides the items of a product not out yet, and a POST naming one of their ids is held to the same date - a file included, which would otherwise be delivered before its release
        if (!$product->isReleased()) {
            return $this->translator->trans('label.unavailable', [], 'shop');
        }

        if (0 === $item->getLimitedQuantity()) {
            return $this->translator->trans('label.unavailable', [], 'shop');
        }

        if ($item->getLimitedQuantity() > 0) {
            $alreadyOrdered = $item->getOrderedQuantity() ?? 0;
            $canAdd = $item->getLimitedQuantity() - $alreadyOrdered;
            if ($canAdd <= 0) {
                return $this->translator->trans('label.no_more_items_available', [], 'shop');
            }
        }

        return null;
    }

    // Last check before payment: validateAddition() ignores basket content, so compare total quantity to stock and catch products taken offline meanwhile
    public function validateCheckout(Basket $basket, array $itemsOfThisKind): ?string
    {
        foreach ($itemsOfThisKind as $id => $itemContent) {
            $item = $this->productItemService->findOneById((int) $id);

            // Deleted outright while the basket held it: there is nothing left to sell and nothing left to name
            if (null === $item) {
                return $this->translator->trans('label.unavailable', [], 'shop');
            }

            $error = $this->validateAddition($item, (int) $itemContent['quantity']);
            if (null !== $error) {
                return $error;
            }

            // What validateAddition() cannot ask, having only ever seen one click at a time
            if ($item->getLimitedQuantity() > 0 && (int) $itemContent['quantity'] > $item->getLimitedQuantity() - ($item->getOrderedQuantity() ?? 0)) {
                return $this->translator->trans('label.no_more_items_available', [], 'shop');
            }
        }

        return null;
    }

    public function toBasketData(object $item, int $quantity): array
    {
        $itemData = $item->toArray();
        unset($itemData['product'], $itemData['creation'], $itemData['position'], $itemData['modification'], $itemData['user'], $itemData['translated']);
        $itemData['media'] = $item->getMedia() ? $item->getMedia()->getName() : null;
        $itemData['file'] = $item->getFile() ? $item->getFile()->getName() : null;
        $itemData['size'] = $item->getFile() ? $item->getFile()->getSize() : null;

        $product = $item->getProduct();

        return [
            'item' => $itemData,
            'parent' => [
                'title' => $product->getTitle(),
                'slug' => $product->getSlug(),
                'image' => $product->getMedias()->isEmpty() ? null : $product->getMedias()[0]->getName(),
                // What the gift card is printed with, copied through checkout as the card is minted from the payment provider's request, which ignores this catalogue
                'giftCardText' => $product->getGiftCardText(),
                'giftCardScratch' => $product->hasGiftCardScratch(),
            ],
            'type' => 'product',
            // What the checkout waits behind an age verification for, PaymentBundle reading it off every line whatever sold it (see Basket::getMinimumAge())
            'age' => $product->getAge(),
            'quantity' => $quantity,
            // Taken out of what the line is sold for, prices being held VAT included (see PaymentBundle's VatCalculator)
            'totalVat' => VatCalculator::included($quantity * $item->getPrice(), (float) $item->getVat()),
            'total' => $quantity * $item->getPrice(),
        ];
    }

    public function getContentFlags(array $itemData): int
    {
        // Added on top of the delivery type (e-mailed card is a service, posted one physical), flagging money bought in advance (Basket::CONTENT_FLAG_GIFT_CARD)
        $giftCard = empty($itemData['item']['giftCardValue']) ? 0 : Basket::CONTENT_FLAG_GIFT_CARD;

        // Read with defaults: order items are frozen snapshots, and old ones lack keys for services or files yet must still display, email and reprint
        if (null !== ($itemData['item']['file'] ?? null)) {
            return Basket::CONTENT_FLAG_DIGITAL | $giftCard;
        }
        if (true === ($itemData['item']['service'] ?? false)) {
            return Basket::CONTENT_FLAG_SERVICE | $giftCard;
        }

        return Basket::CONTENT_FLAG_PHYSICAL | $giftCard;
    }

    // Whether a visible article is posted rather than downloaded or served, so a shop selling only files or services is not told to fill a delivery grid - see ShippingBasketItemProviderInterface
    public function shipsParcels(): bool
    {
        return $this->productItemRepository->hasSellableParcel();
    }

    // What the line weighs, the article's own weight taken as many times as it was ordered - see WeighableBasketItemProviderInterface
    public function getWeight(array $itemData): ?int
    {
        // Only what is posted weighs anything: a download and a service leave the parcel alone, and so does a card sent by e-mail, which getContentFlags() already reads as a service
        if (0 === (Basket::CONTENT_FLAG_PHYSICAL & $this->getContentFlags($itemData))) {
            return null;
        }

        // Read with defaults, like the flags above: a line snapshotted before this bundle weighed anything carries no such key, and an unweighed article is counted as nothing rather than as zero
        $weight = $itemData['item']['weight'] ?? null;

        return null === $weight ? null : (int) $weight * max(1, (int) ($itemData['quantity'] ?? 1));
    }

    public function onBasketValidated(Basket $basket, array $itemsOfThisKind, array $requestData): array
    {
        // A plain product purchase carries nothing across the payment: what is ordered is already on the basket
        return [];
    }

    public function onBasketPaid(Basket $basket, array $itemsOfThisKind, array $checkoutData): void
    {
        $hasDigital = false;

        foreach ($itemsOfThisKind as $id => $itemContent) {
            // Reads what the buyer is owed from the basket snapshot, so editing or deleting an item never costs them the file they paid for
            if (!empty($itemContent['item']['file'])) {
                $hasDigital = true;
            }

            $this->issueGiftCards($basket, $itemContent);

            // A test-mode basket counts no stock: PaymentBundle mints its cards as test cards and files are still sent to try the whole delivery
            if (!$basket->isTestMode()) {
                $this->countOrdered($basket, $id, (int) $itemContent['quantity']);
            }
        }

        if ($hasDigital) {
            $this->messageBus->dispatch(new ProductItemDownloadMessage($basket->getId()));
        }
    }

    // A card is born here and nowhere else: the order is settled, so the money behind it exists. One card per unit bought, each with its own code - two cards of 20 € are not one of 40
    private function issueGiftCards(Basket $basket, array $itemContent): void
    {
        $giftCardValue = (int) ($itemContent['item']['giftCardValue'] ?? 0);
        if ($giftCardValue <= 0) {
            return;
        }

        // Read off the basket and not off the product: the visual it was bought with is what the card keeps, whatever the catalogue has been changed to since
        $design = new GiftCardDesign(
            $itemContent['parent']['image'] ?? null,
            $itemContent['parent']['giftCardText'] ?? null,
            $itemContent['parent']['giftCardScratch'] ?? true,
        );

        // The amount too: a card is worth what was paid for it, and a value re-priced between the checkout and the payment notice must not mint a card of another amount
        for ($i = 0; $i < $itemContent['quantity']; ++$i) {
            $this->giftCardService->issue($giftCardValue, (string) ($basket->getCurrency() ?? $itemContent['item']['currency'] ?? 'eur'), $basket, null, $design);
        }
    }

    // Counts stock last, skipping deleted items and lines at zero or below; an oversell is kept and reported to the shop, since the customer has paid
    private function countOrdered(Basket $basket, int | string $id, int $quantity): void
    {
        $item = $this->productItemService->findOneById($id);
        if (null === $item || $quantity <= 0) {
            return;
        }

        $item->setModification(new \DateTimeImmutable());

        if ($this->productItemRepository->claimOrdered($item, $quantity)) {
            return;
        }

        $this->productItemRepository->addOrdered($item, $quantity);
        $this->logger->critical('Basket {number}: item {id} oversold, {quantity} paid for past its stock', ['number' => $basket->getNumber(), 'id' => $id, 'quantity' => $quantity]);
    }

    // A full refund takes back what the payment handed over: the stock it counted, a test basket having counted none, and the download links it sent - the gift cards being PaymentBundle's own to switch off
    public function onBasketRefunded(Basket $basket, array $itemsOfThisKind): void
    {
        if (!$basket->isTestMode()) {
            foreach ($itemsOfThisKind as $id => $itemContent) {
                $this->productItemRepository->releaseOrdered((int) $id, (int) ($itemContent['quantity'] ?? 0));
            }
        }

        $this->productItemDownloadRepository->expireByBasket((int) $basket->getId(), new \DateTimeImmutable());
    }
}
