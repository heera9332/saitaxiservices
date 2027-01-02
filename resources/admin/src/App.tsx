import { lazy, Suspense } from 'react';
import { Navigate, Route, Routes, useLocation, useOutletContext } from 'react-router-dom';
import { AdminPanelSkeleton } from '@/components/admin-panel-skeleton';
import { useProfile } from '@/hooks/use-profile';
import { SignInPage } from '@/pages/SignInPage';
import { SignUpPage } from '@/pages/SignUpPage';
import { ForgotPasswordPage } from '@/pages/ForgotPasswordPage';
import { ResetPasswordPage } from '@/pages/ResetPasswordPage';
import type { User } from '@/types';

const AdminLayout = lazy(() => import('@/components/admin-layout'));
const DashboardPage = lazy(() => import('@/pages/DashboardPage'));
const BookingsPage = lazy(() => import('@/pages/BookingsPage'));
const OrdersPage = lazy(() => import('@/pages/OrdersPage'));
const PaymentSettingsPage = lazy(() => import('@/pages/PaymentSettingsPage'));
const CategoriesPage = lazy(() => import('@/pages/CategoriesPage'));
const PostsPage = lazy(() => import('@/pages/PostsPage'));
const CarsPage = lazy(() => import('@/pages/CarsPage'));
const TourEnquiriesPage = lazy(() => import('@/pages/TourEnquiriesPage'));
const UsersPage = lazy(() => import('@/pages/UsersPage'));
const MediaPage = lazy(() => import('@/pages/MediaPage'));
const GlobalSettingsPage = lazy(() => import('@/pages/GlobalSettingsPage'));
const AppearancePage = lazy(() => import('@/pages/AppearancePage'));

function RequireStaff({ appName }: { appName: string }) {
    const location = useLocation();
    const { token, profile } = useProfile();
    if (token && profile.isPending) return <AdminPanelSkeleton />;
    if (!token || !profile.data) {
        return <Navigate to="/signin" replace state={{ from: location.pathname + location.search + location.hash }} />;
    }
    return <AdminLayout appName={appName} user={profile.data.user} />;
}

function AdminUsers() {
    const user = useOutletContext<User>();
    return user.role === 'admin' ? <UsersPage /> : <Navigate to="/" replace />;
}

export function App({ appName }: { appName: string }) {
    return (
        <Suspense fallback={<AdminPanelSkeleton />}>
            <Routes>
                <Route path="signin" element={<SignInPage appName={appName} />} />
                <Route path="signup" element={<SignUpPage appName={appName} />} />
                <Route path="forgot-password" element={<ForgotPasswordPage appName={appName} />} />
                <Route path="reset-password" element={<ResetPasswordPage appName={appName} />} />
                <Route element={<RequireStaff appName={appName} />}>
                    <Route index element={<DashboardPage />} />
                    <Route path="bookings" element={<BookingsPage />} />
                    <Route path="orders" element={<OrdersPage />} />
                    <Route path="tour-management" element={<TourEnquiriesPage />} />
                    <Route path="cars" element={<CarsPage />} />
                    <Route path="categories" element={<CategoriesPage />} />
                    <Route path="posts" element={<PostsPage key="post" type="post" />} />
                    <Route path="pages" element={<PostsPage key="page" type="page" />} />
                    <Route path="users" element={<AdminUsers />} />
                    <Route path="media" element={<MediaPage />} />
                    <Route path="settings/global" element={<GlobalSettingsPage />} />
                    <Route path="settings/payments" element={<PaymentSettingsPage />} />
                    <Route path="appearance" element={<AppearancePage />} />
                    <Route path="vehicles" element={<Navigate to="/cars" replace />} />
                    <Route path="drivers" element={<Navigate to="/bookings" replace />} />
                    <Route path="*" element={<Navigate to="/" replace />} />
                </Route>
            </Routes>
        </Suspense>
    );
}
