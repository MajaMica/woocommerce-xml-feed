<?php

declare(strict_types=1);

namespace ZenCode\CommerceFeed\Product;

enum CategoryMode: string
{
    case Legacy = 'legacy';
    case Hierarchical = 'hierarchical';
}
