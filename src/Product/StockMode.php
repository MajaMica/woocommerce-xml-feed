<?php

declare(strict_types=1);

namespace ZenCode\CommerceFeed\Product;

enum StockMode: string
{
    case Fixed = 'fixed';
    case Inventory = 'inventory';
    case Hybrid = 'hybrid';
}
