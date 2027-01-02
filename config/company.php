<?php

return [
    'name' => env('APP_NAME', 'Sai Taxi Service'),
    'tagline' => 'Reliable, comfortable, and affordable taxi services for local rides, outstation trips, airport transfers, and every journey in between.',
    'phone' => env('COMPANY_PHONE', '+91 98000 00000'),
    'phone_href' => env('COMPANY_PHONE_HREF', '+919800000000'),
    'whatsapp' => env('COMPANY_WHATSAPP', '919800000000'),
    'email' => env('COMPANY_EMAIL', 'booking@saitaxiservice.com'),
    'address' => env('COMPANY_ADDRESS', 'Update your office address in config/company.php'),
    'city' => env('COMPANY_CITY', 'Mathura'),
    'region' => env('COMPANY_REGION', 'Uttar Pradesh'),
    'country' => 'IN',
    'social' => [
        'facebook' => env('COMPANY_FACEBOOK_URL', ''),
        'instagram' => env('COMPANY_INSTAGRAM_URL', ''),
        'twitter' => env('COMPANY_TWITTER_URL', ''),
    ],
    'locations' => [
        'Mathura',
        'Vrindavan',
        'Agra',
        'Delhi NCR',
        'Noida',
        'Jaipur',
    ],
    'services' => [
        [
            'icon' => 'map-pin',
            'title' => 'Local Taxi Service',
            'description' => 'Point-to-point city rides and hourly cabs for shopping, meetings, and daily errands.',
            'trip_type' => 'local',
        ],
        [
            'icon' => 'route',
            'title' => 'Outstation Taxi',
            'description' => 'Comfortable intercity travel with experienced highway drivers for round-trip journeys.',
            'trip_type' => 'round_trip',
        ],
        [
            'icon' => 'plane',
            'title' => 'Airport Pickup & Drop',
            'description' => 'On-time airport transfers with pickup scheduling aligned to your flight timings.',
            'trip_type' => 'one_way',
        ],
        [
            'icon' => 'arrow-right',
            'title' => 'One-Way Taxi',
            'description' => 'Pay only for your drop journey across popular intercity routes without return fare.',
            'trip_type' => 'one_way',
        ],
        [
            'icon' => 'briefcase',
            'title' => 'Corporate Travel',
            'description' => 'Punctual, clean executive sedans and SUVs tailored for business travel needs.',
            'trip_type' => 'round_trip',
        ],
        [
            'icon' => 'sparkles',
            'title' => 'Wedding & Event Transportation',
            'description' => 'Coordinated cars and Tempo Travellers for wedding guests, families, and functions.',
            'trip_type' => 'local',
        ],
        [
            'icon' => 'clock',
            'title' => 'Full-Day Car Rental',
            'description' => 'Keep a dedicated car and chauffeur with you for sightseeing or multi-stop schedules.',
            'trip_type' => 'local',
        ],
        [
            'icon' => 'compass',
            'title' => 'Tourist & Holiday Trips',
            'description' => 'Curated pilgrimage and holiday tours with flexible itineraries and verified chauffeurs.',
            'trip_type' => 'round_trip',
        ],
    ],
    'routes' => [
        [
            'from' => 'Delhi Airport',
            'to' => 'Mathura',
            'distance' => '~160 km',
            'duration' => '~3 hrs',
            'trip_type' => 'one_way',
        ],
        [
            'from' => 'Delhi Airport',
            'to' => 'Vrindavan',
            'distance' => '~165 km',
            'duration' => '~3.5 hrs',
            'trip_type' => 'one_way',
        ],
        [
            'from' => 'Mathura',
            'to' => 'Agra',
            'distance' => '~60 km',
            'duration' => '~1.5 hrs',
            'trip_type' => 'round_trip',
        ],
        [
            'from' => 'Mathura',
            'to' => 'Jaipur',
            'distance' => '~225 km',
            'duration' => '~4.5 hrs',
            'trip_type' => 'round_trip',
        ],
        [
            'from' => 'Noida',
            'to' => 'Agra',
            'distance' => '~200 km',
            'duration' => '~3.5 hrs',
            'trip_type' => 'one_way',
        ],
        [
            'from' => 'Delhi',
            'to' => 'Agra',
            'distance' => '~230 km',
            'duration' => '~4 hrs',
            'trip_type' => 'round_trip',
        ],
    ],
    'benefits' => [
        [
            'icon' => 'shield-check',
            'title' => 'Professional & Verified Drivers',
            'description' => 'Courteous, background-verified chauffeurs familiar with city roads and highways.',
        ],
        [
            'icon' => 'receipt',
            'title' => 'Affordable & Transparent Pricing',
            'description' => 'Clear per-km and hourly estimates shown upfront before you place your order.',
        ],
        [
            'icon' => 'car',
            'title' => 'Clean & Well-Maintained Vehicles',
            'description' => 'Sanitized, air-conditioned hatchbacks, sedans, SUVs, and Tempo Travellers.',
        ],
        [
            'icon' => 'heart-handshake',
            'title' => 'Comfortable & Safe Journeys',
            'description' => 'Thoughtful hospitality with optional mobility assistance on every ride.',
        ],
        [
            'icon' => 'zap',
            'title' => 'Convenient Booking Process',
            'description' => 'Enter your trip in seconds, pick your car at checkout, and pay via COD or Razorpay.',
        ],
        [
            'icon' => 'clock-check',
            'title' => 'On-Time Pickup & Drop-Off',
            'description' => 'Reliable scheduling for early-morning airport runs, weddings, and family trips.',
        ],
    ],
    'faqs' => [
        [
            'question' => 'How can I book a taxi?',
            'answer' => 'Choose your trip type, pickup and drop-off locations, and date/time in the booking form. Continue to checkout to pick your vehicle, enter your contact details, and confirm with Cash on Delivery or Razorpay.',
        ],
        [
            'question' => 'Do you provide one-way outstation taxis?',
            'answer' => 'Yes. Select the "One Way" tab in the booking form to book intercity drops without paying for a return journey.',
        ],
        [
            'question' => 'How are taxi fares calculated?',
            'answer' => 'One-way and round-trip fares are calculated from distance and the selected vehicle’s per-km rate with a minimum base fare. Local rentals are calculated by duration in hours.',
        ],
        [
            'question' => 'Can I schedule a ride in advance?',
            'answer' => 'Yes. Select any future pickup date and time (IST) when booking, and for round trips include your return schedule.',
        ],
        [
            'question' => 'What types of vehicles are available?',
            'answer' => 'Our fleet includes Hatchbacks, Sedans, SUVs, Ertiga, Innova Crysta, Executive Luxury sedans, and Tempo Travellers — availability is displayed live in the Fleet section and at checkout.',
        ],
        [
            'question' => 'What is your cancellation policy?',
            'answer' => 'To modify or cancel a confirmed booking, call us directly or share your booking number on WhatsApp as early as possible before pickup time.',
        ],
    ],
];
