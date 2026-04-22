<?php

namespace App\SharedBundle\Enum;

enum AggregateType: string
{
    case ORDER   = 'Order';
    case PRODUCT = 'Product';
}
