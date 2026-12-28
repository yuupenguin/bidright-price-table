<?php

namespace Yuupenguin\BidRightPriceTable\Fieldtypes;

use Statamic\Fields\Fieldtype;
use Yuupenguin\BidRightPriceTable\Support\PriceTable as Calculator;

class PriceTable extends Fieldtype
{
    protected static $handle = 'bidright_price_table';

    protected static $title = 'BidRight Price Table';

    public $categories = ['structured'];

    protected $keywords = ['price', 'pricing', 'estimate', 'quote', 'table', 'csv', 'invoice', 'menu'];

    protected $icon = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M3 5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5zm2 2v2h6V7H5zm8 0v2h6V7h-6zM5 11v2h6v-2H5zm8 0v2h6v-2h-6zM5 15v2h6v-2H5zm8 0v2h6v-2h-6z"/></svg>';

    protected function configFieldItems(): array
    {
        return [
            'currency' => [
                'display' => 'Default currency',
                'instructions' => 'ISO 4217 code, for example USD, EUR, GBP or JPY.',
                'type' => 'text',
                'default' => 'USD',
                'width' => 33,
            ],
            'locale' => [
                'display' => 'Default locale',
                'instructions' => 'Used for number and currency formatting, for example en-US or ja-JP.',
                'type' => 'text',
                'default' => 'en-US',
                'width' => 33,
            ],
            'tax_rate' => [
                'display' => 'Default tax rate (%)',
                'instructions' => 'Applied to rows that do not set their own tax rate.',
                'type' => 'float',
                'default' => 0,
                'width' => 34,
            ],
        ];
    }

    public function preProcess($value)
    {
        $table = Calculator::normalize($value, $this->config());
        if ($table['rows'] === []) {
            $table['rows'][] = [
                'item' => '', 'description' => '', 'unit' => '',
                'quantity' => 1, 'unit_price' => 0, 'tax_rate' => null,
            ];
        }
        return $table;
    }

    public function process($value)
    {
        return Calculator::normalize($value, $this->config());
    }

    public function augment($value)
    {
        return Calculator::calculate($value, $this->config());
    }

    public function preProcessIndex($value)
    {
        $calculated = Calculator::calculate($value, $this->config());
        return count($calculated['rows']).' rows · '.$calculated['total_formatted'];
    }

    public function previewValue(): mixed
    {
        return Calculator::normalize([
            'currency' => 'USD', 'locale' => 'en-US', 'tax_rate' => 10,
            'rows' => [['item' => 'Example service', 'description' => '', 'unit' => 'hour', 'quantity' => 2, 'unit_price' => 75, 'tax_rate' => null]],
        ]);
    }
}
