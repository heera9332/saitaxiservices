<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Cod = 'cod';
    case Razorpay = 'razorpay';
    case PayNow = 'pay_now';
}
