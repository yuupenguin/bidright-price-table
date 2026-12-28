<?php

namespace Yuupenguin\BidRightPriceTable;

use Statamic\Providers\AddonServiceProvider;
use Yuupenguin\BidRightPriceTable\Fieldtypes\PriceTable;
use Yuupenguin\BidRightPriceTable\Tags\BidRightPriceTable;

class ServiceProvider extends AddonServiceProvider
{
    protected $fieldtypes = [PriceTable::class];

    protected $tags = [BidRightPriceTable::class];

    protected $vite = [
        'input' => [
            'resources/js/addon.js',
            'resources/css/addon.css',
        ],
        'publicDirectory' => 'resources/dist',
    ];

    protected $viewNamespace = 'bidright-price-table';
}
