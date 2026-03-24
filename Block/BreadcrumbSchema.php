<?php
namespace KakuFancyDresses\ProductSchema\Block;

use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;
use Magento\Framework\Registry;
use Magento\Catalog\Model\Category;
use Magento\Store\Model\StoreManagerInterface;

class BreadcrumbSchema extends Template
{
    protected Registry $registry;
    protected StoreManagerInterface $storeManager;

    public function __construct(
        Context $context,
        Registry $registry,
        StoreManagerInterface $storeManager,
        array $data = []
    ) {
        $this->registry     = $registry;
        $this->storeManager = $storeManager;
        parent::__construct($context, $data);
    }

    public function getSchemaData(): array
    {
        $category = $this->registry->registry('current_category');
        if (!$category) return [];

        $store   = $this->storeManager->getStore();
        $baseUrl = $store->getBaseUrl();

        $itemList = [
            [
                '@type'    => 'ListItem',
                'position' => 1,
                'name'     => 'Home',
                'item'     => rtrim($baseUrl, '/'),
            ]
        ];

        $position = 2;
        $path     = $category->getPathIds();

        foreach ($path as $catId) {
            if ($catId <= 2) continue; // skip root

            try {
                /** @var Category $cat */
                $cat = \Magento\Framework\App\ObjectManager::getInstance()
                    ->create(Category::class)
                    ->load($catId);

                if ($cat->getId() && $cat->getIsActive()) {
                    $itemList[] = [
                        '@type'    => 'ListItem',
                        'position' => $position++,
                        'name'     => $cat->getName(),
                        'item'     => $cat->getUrl(),
                    ];
                }
            } catch (\Exception $e) {}
        }

        return [
            '@context'        => 'https://schema.org',
            '@type'           => 'BreadcrumbList',
            'itemListElement' => $itemList,
        ];
    }
}
