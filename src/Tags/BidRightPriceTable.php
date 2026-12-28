<?php

namespace Yuupenguin\BidRightPriceTable\Tags;

use Statamic\Tags\Tags;
use Yuupenguin\BidRightPriceTable\Support\PriceTable;

class BidRightPriceTable extends Tags
{
    protected static $handle = 'bidright_price_table';

    /**
     * Render an accessible price table.
     * Antlers: {{ bidright_price_table :field="price_table" caption="Estimate" }}
     * Blade:   <s:bidright_price_table :field="$price_table" caption="Estimate" />
     */
    public function index(): string
    {
        $field = $this->params->get('field');
        if (is_object($field) && method_exists($field, 'value')) {
            $field = $field->value();
        }
        if (is_object($field) && method_exists($field, 'raw')) {
            $field = $field->raw();
        }
        $table = PriceTable::calculate(is_array($field) ? $field : []);
        if ($table['is_empty']) {
            return '';
        }
        return view('bidright-price-table::table', [
            'table' => $table,
            'caption' => (string) $this->params->get('caption', 'Price table'),
            'class' => (string) $this->params->get('class', 'bidright-price-table'),
            'showTax' => $this->params->bool('show_tax', true),
            'showDiscount' => $this->params->bool('show_discount', true),
        ])->render();
    }
}
