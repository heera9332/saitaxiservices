<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Cod = 'cod';
    case PayNow = 'pay_now';
}
