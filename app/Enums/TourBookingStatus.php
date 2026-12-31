<?php

namespace App\Enums;

enum TourBookingStatus: string
{
    case Pending = 'Pending';
    case Confirmed = 'Confirmed';
    case InProgress = 'In Progress';
    case Completed = 'Completed';
    case Cancelled = 'Cancelled';
}
