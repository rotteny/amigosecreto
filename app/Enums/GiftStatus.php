<?php

namespace App\Enums;

enum GiftStatus: string
{
    case None = 'none';
    case Bought = 'bought';
    case Shipped = 'shipped';
    case Received = 'received';
}
