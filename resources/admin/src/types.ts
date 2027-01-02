export type ThemeMode = 'light' | 'dark' | 'system';

export type ThemeScope = 'admin' | 'website';

export interface ThemeConfig {
    preset: string;
    radius: string;
    mode: ThemeMode;
    light: Record<string, string>;
    dark: Record<string, string>;
}

export interface ThemePreset {
    label: string;
    swatch: string;
    light: Record<string, string>;
    dark: Record<string, string>;
}

export interface User {
    id: number;
    name: string;
    email: string;
    role: 'admin' | 'dispatcher' | 'customer' | 'driver';
    phone: string | null;
}

export interface Car {
    id: number;
    car_name: string;
    car_image: string | null;
    passengers: number;
    bags: number;
    fuel_type: string | null;
    ac_type: string | null;
    transmission_type: string | null;
    car_model: string | null;
    description: string | null;
    price_per_km: number | null;
    price_per_km_one_way: number | null;
    price_per_hour: number | null;
    base_fare: number | null;
    is_featured: boolean;
    sort_order: number;
    bookings_count: number;
    one_way_rate: number;
    round_trip_rate: number;
    hourly_rate: number;
    status: boolean;
}

export interface TourEnquiry {
    id: number;
    client_name: string;
    contact_number: string | null;
    trip_start_date: string | null;
    package_details: string | null;
    booking_status: string;
}

export interface Booking {
    id: number;
    booking_no: string;
    name: string;
    phone: string;
    pickup_location: string;
    drop_location: string;
    ride_date: string | null;
    ride_time: string | null;
    vehicle_type: string | null;
    driver_name: string | null;
    driver_phone: string | null;
    fare: number;
    status: 'pending' | 'confirmed' | 'completed' | 'cancelled';
    payment_status: string | null;
    note: string | null;
}

export interface DashboardStats {
    total_bookings: number;
    pending_bookings: number;
    active_cars: number;
    tour_packages: number;
    tour_enquiries: number;
    published_posts: number;
    confirmed_revenue: number;
}

export type PostCategory = {
    id: number;
    parent_id: number | null;
    name: string;
    slug: string;
    description: string | null;
    status: 'active' | 'inactive';
    posts_count: number;
};

export type CategoryRow = PostCategory & {
    path: string;
    ancestors: number[];
    hasChildren: boolean;
};

export type Post = {
    id: number;
    post_type: 'post' | 'page';
    title: string;
    slug: string;
    category: Pick<PostCategory, 'id' | 'name'> | null;
    status: 'draft' | 'published' | 'archived';
    published_at: string | null;
    excerpt: string | null;
    content: string | null;
    featured_image: string | null;
    meta_title: string | null;
    meta_description: string | null;
};
