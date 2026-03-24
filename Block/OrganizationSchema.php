<?php
namespace KakuFancyDresses\ProductSchema\Block;

use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;
use Magento\Store\Model\StoreManagerInterface;

class OrganizationSchema extends Template
{
    protected StoreManagerInterface $storeManager;

    public function __construct(
        Context $context,
        StoreManagerInterface $storeManager,
        array $data = []
    ) {
        $this->storeManager = $storeManager;
        parent::__construct($context, $data);
    }

    public function getSchemas(): array
    {
        $store   = $this->storeManager->getStore();
        $baseUrl = rtrim($store->getBaseUrl(), '/');
        $logoUrl = $store->getBaseUrl(\Magento\Framework\UrlInterface::URL_TYPE_MEDIA) . 'logo/default/logo.png';

        $organization = [
            '@context' => 'https://schema.org',
            '@type'    => ['Organization', 'LocalBusiness'],
            'name'     => 'Kaku Fancy Dresses',
            'url'      => $baseUrl,
            'logo'     => $logoUrl,
            'image'    => $logoUrl,
            'description' => 'Kaku Fancy Dresses - India\'s leading kids fancy dress costume store. Shop school event costumes, role play outfits & more.',
            'address'  => [
                '@type'           => 'PostalAddress',
                'addressCountry'  => 'IN',
                'addressLocality' => 'India',
            ],
            'contactPoint' => [
                '@type'       => 'ContactPoint',
                'contactType' => 'customer service',
                'availableLanguage' => ['English', 'Hindi'],
            ],
            'sameAs' => [
                'https://www.facebook.com/kakufancydresses',
                'https://www.instagram.com/kakufancydresses',
            ],
        ];

        $website = [
            '@context'        => 'https://schema.org',
            '@type'           => 'WebSite',
            'name'            => 'Kaku Fancy Dresses',
            'url'             => $baseUrl,
            'potentialAction' => [
                '@type'       => 'SearchAction',
                'target'      => [
                    '@type'       => 'EntryPoint',
                    'urlTemplate' => $baseUrl . '/catalogsearch/result/?q={search_term_string}',
                ],
                'query-input' => 'required name=search_term_string',
            ],
        ];

        return [$organization, $website];
    }
}
