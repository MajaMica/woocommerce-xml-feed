<?php

declare(strict_types=1);

namespace ZenCode\CommerceFeed\Xml;

final class FeedSchema
{
    public const ROOT = 'Products';

    public const PRODUCT = 'Product';

    public const FIELDS = [
        'EAN' => 'ean',
        'SKU' => 'sku',
        'Name' => 'name',
        'Description' => 'description',
        'Images' => 'images',
        'Brand' => 'brand',
        'BackendCategory' => 'categoryPath',
        'NabavnaCena' => 'purchasePrice',
        'ProdajnaCena' => 'salePrice',
        'TaxClass' => 'taxClass',
        'Width' => 'width',
        'Length' => 'length',
        'Height' => 'height',
        'Weight' => 'weight',
        'Color' => 'color',
        'Size' => 'size',
        'GroupID' => 'groupId',
        'Lager' => 'stock',
    ];

    /** @return list<string> */
    public static function fieldNames(): array
    {
        return array_keys(self::FIELDS);
    }
}
