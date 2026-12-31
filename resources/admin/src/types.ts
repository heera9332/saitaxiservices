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
    role: 'admin' | 'dispatcher' | 'customer';
    phone: string | null;
}

export interface VehicleType {
    id: number;
    name: string;
    slug: string;
    capacity: number;
    luggage_capacity: number;
    base_fare: number;
    per_km_rate: number;
    description: string | null;
    features: string[];
    is_active: boolean;
    sort_order: number;
    drivers_count?: number;
    bookings_count?: number;
}

export interface Driver {
    id: number;
    name: string;
    phone: string;
    email: string | null;
    license_number: string;
    vehicle_type_id: number | null;
    vehicle_type?: { id: number; name: string } | null;
    vehicle_number: string | null;
    vehicle_model: string | null;
    status: 'available' | 'busy' | 'offline';
    rating: number;
    total_trips: number;
}

export interface Booking {
    id: number;
    booking_code: string;
    customer_name: string;
    customer_phone: string;
    customer_email: string | null;
    pickup_location: string;
    dropoff_location: string;
    pickup_at: string;
    trip_type: 'one_way' | 'round_trip' | 'airport' | 'hourly';
    vehicle_type_id: number | null;
    vehicle_type?: { id: number; name: string } | null;
    driver_id: number | null;
    driver?: { id: number; name: string; phone: string; vehicle_number: string | null } | null;
    passengers: number;
    distance_km: number | null;
    estimated_fare: number;
    status: 'pending' | 'confirmed' | 'assigned' | 'completed' | 'cancelled';
    notes: string | null;
    created_at: string;
}

export interface DashboardStats {
    total_bookings: number;
    pending_bookings: number;
    active_drivers: number;
    total_drivers: number;
    vehicle_types: number;
    completed_revenue: number;
}
