<?php
namespace KakuFancyDresses\ProductSchema\Block;

use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;
use Magento\Framework\Registry;
use Magento\CatalogInventory\Api\StockRegistryInterface;
use Magento\Review\Model\ReviewFactory;
use Magento\Store\Model\StoreManagerInterface;

class ProductSchema extends Template
{
    protected Registry $registry;
    protected StockRegistryInterface $stockRegistry;
    protected ReviewFactory $reviewFactory;
    protected StoreManagerInterface $storeManager;

    public function __construct(
        Context $context,
        Registry $registry,
        StockRegistryInterface $stockRegistry,
        ReviewFactory $reviewFactory,
        StoreManagerInterface $storeManager,
        array $data = []
    ) {
        $this->registry      = $registry;
        $this->stockRegistry = $stockRegistry;
        $this->reviewFactory = $reviewFactory;
        $this->storeManager  = $storeManager;
        parent::__construct($context, $data);
    }

    public function getSchemaData(): array
    {
        $product = $this->registry->registry('current_product');
        if (!$product) return [];

        $store   = $this->storeManager->getStore();
        $mediaUrl = $store->getBaseUrl(\Magento\Framework\UrlInterface::URL_TYPE_MEDIA);

        // Image
        $imageUrl = '';
        if ($product->getImage() && $product->getImage() !== 'no_selection') {
            $imageUrl = $mediaUrl . 'catalog/product' . $product->getImage();
        }

        // Stock
        $stockItem    = $this->stockRegistry->getStockItem($product->getId());
        $availability = $stockItem->getIsInStock()
            ? 'https://schema.org/InStock'
            : 'https://schema.org/OutOfStock';

        $price = number_format((float)$product->getFinalPrice(), 2, '.', '');

        // Build image array properly
        $images = [];
        if ($imageUrl) {
            $images = [$imageUrl];
            // Also try small_image and thumbnail as fallback
            if ($product->getSmallImage() && $product->getSmallImage() !== 'no_selection') {
                $smallImg = $mediaUrl . 'catalog/product' . $product->getSmallImage();
                if ($smallImg !== $imageUrl) $images[] = $smallImg;
            }
        }

        $schema = [
            '@context'    => 'https://schema.org/',
            '@type'       => 'Product',
            'name'        => $product->getName(),
            'description' => strip_tags((string)($product->getShortDescription() ?: $product->getName())),
            'sku'         => $product->getSku(),
            'mpn'         => $product->getSku(),
            'url'         => $product->getProductUrl(),
            'brand'       => ['@type' => 'Brand', 'name' => 'Kaku Fancy Dresses'],
            'offers'      => [
                '@type'                   => 'Offer',
                'url'                     => $product->getProductUrl(),
                'priceCurrency'           => 'INR',
                'price'                   => $price,
                'priceValidUntil'         => date('Y-12-31', strtotime('+1 year')),
                'availability'            => $availability,
                'itemCondition'           => 'https://schema.org/NewCondition',
                'seller'                  => ['@type' => 'Organization', 'name' => 'Kaku Fancy Dresses'],
                'shippingDetails'         => [
                    '@type'             => 'OfferShippingDetails',
                    'shippingRate'      => [
                        '@type'    => 'MonetaryAmount',
                        'value'    => '0',
                        'currency' => 'INR',
                    ],
                    'shippingDestination' => [
                        '@type'           => 'DefinedRegion',
                        'addressCountry'  => 'IN',
                    ],
                    'deliveryTime' => [
                        '@type'       => 'ShippingDeliveryTime',
                        'handlingTime' => [
                            '@type'   => 'QuantitativeValue',
                            'minValue' => 0,
                            'maxValue' => 1,
                            'unitCode' => 'DAY',
                        ],
                        'transitTime' => [
                            '@type'   => 'QuantitativeValue',
                            'minValue' => 3,
                            'maxValue' => 5,
                            'unitCode' => 'DAY',
                        ],
                    ],
                ],
                'hasMerchantReturnPolicy' => [
                    '@type'               => 'MerchantReturnPolicy',
                    'applicableCountry'   => 'IN',
                    'returnPolicyCategory' => 'https://schema.org/MerchantReturnFiniteReturnWindow',
                    'merchantReturnDays'  => 7,
                    'returnMethod'        => 'https://schema.org/ReturnByMail',
                    'returnFees'          => 'https://schema.org/FreeReturn',
                ],
            ],
        ];

        // Add images
        if (!empty($images)) {
            $schema['image'] = count($images) === 1 ? $images[0] : $images;
        }

        // Ratings
        try {
            $reviewModel = $this->reviewFactory->create();
            $reviewModel->getEntitySummary($product, $store->getId());
            $ratingSummary = $product->getRatingSummary();
            if ($ratingSummary && $ratingSummary->getReviewsCount() > 0) {
                $schema['aggregateRating'] = [
                    '@type'       => 'AggregateRating',
                    'ratingValue' => (string)round(($ratingSummary->getRatingSummary() / 100) * 5, 1),
                    'reviewCount' => (string)$ratingSummary->getReviewsCount(),
                    'bestRating'  => '5',
                    'worstRating' => '1',
                ];
            }
        } catch (\Exception $e) {}

        return $schema;
    }
}
