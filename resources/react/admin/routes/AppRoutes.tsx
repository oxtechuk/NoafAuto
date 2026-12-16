import React, { Suspense } from 'react';
import { Routes, Route, Navigate } from 'react-router-dom';
import { AdminLayout } from '../layouts/AdminLayout';
import { LoginPage } from '../pages/LoginPage';
import { RequireAuth, useAuth } from '../context/AuthContext';
import { Skeleton, TableSkeleton } from '../../shared/components/ui/Skeleton';

const RequireAdmin: React.FC<{ children: React.ReactNode }> = ({ children }) => {
    const { user, hasRole } = useAuth();
    const isAdmin = user?.role === 'admin' || hasRole('admin');
    return isAdmin ? <>{children}</> : <Navigate to="/" replace />;
};

const Guard: React.FC<{ permission: string | string[]; children: React.ReactNode }> = ({ permission, children }) => {
    const { user, can, hasRole } = useAuth();
    const isAdmin = user?.role === 'admin' || hasRole('admin');
    const allowed = isAdmin || (Array.isArray(permission) ? permission.some((p) => can(p)) : can(permission));
    if (!allowed) {
        return <Navigate to="/" replace />;
    }
    return <Suspense fallback={<PageFallback />}>{children}</Suspense>;
};

// Generic page skeleton (title, stat cards, table) for lazy loaded routes
const PageFallback: React.FC = () => (
    <div aria-busy="true" className="space-y-6 p-2">
        <div className="space-y-2">
            <Skeleton className="h-7 w-48" />
            <Skeleton className="h-4 w-72" />
        </div>
        <div className="grid grid-cols-2 gap-4 lg:grid-cols-4">
            {Array.from({ length: 4 }).map((_, index) => (
                <Skeleton key={index} className="h-24 w-full" />
            ))}
        </div>
        <div className="overflow-hidden rounded-[var(--radius-lg)] border border-[var(--border-default)] bg-[var(--surface-primary,#fff)]">
            <TableSkeleton rows={6} cols={5} />
        </div>
    </div>
);

// Lazy Loaded Main Pages for code-splitting
const DashboardPage = React.lazy(() => import('../pages/DashboardPage').then(m => ({ default: m.DashboardPage })));
const TasksPage = React.lazy(() => import('../pages/TasksPage').then(m => ({ default: m.TasksPage })));
const LeadsPage = React.lazy(() => import('../pages/LeadsPage').then(m => ({ default: m.LeadsPage })));
const BookingsPage = React.lazy(() => import('../pages/BookingsPage').then(m => ({ default: m.BookingsPage })));
const CarsPage = React.lazy(() => import('../pages/CarsPage').then(m => ({ default: m.CarsPage })));
const CarFormPage = React.lazy(() => import('../pages/CarFormPage').then(m => ({ default: m.CarFormPage })));
const EmployeesPage = React.lazy(() => import('../pages/EmployeesPage').then(m => ({ default: m.EmployeesPage })));
const RolesPage = React.lazy(() => import('../pages/RolesPage').then(m => ({ default: m.RolesPage })));
const SettingsPage = React.lazy(() => import('../pages/SettingsPage').then(m => ({ default: m.SettingsPage })));
const ReportsPage = React.lazy(() => import('../pages/ReportsPage').then(m => ({ default: m.ReportsPage })));
const ModulesPage = React.lazy(() => import('../pages/ModulesPage').then(m => ({ default: m.ModulesPage })));
const UpdatesPage = React.lazy(() => import('../pages/UpdatesPage').then(m => ({ default: m.UpdatesPage })));
const AiAssistantPage = React.lazy(() => import('../pages/AiAssistantPage').then(m => ({ default: m.AiAssistantPage })));
const WhatsAppPage = React.lazy(() => import('../pages/WhatsAppPage').then(m => ({ default: m.WhatsAppPage })));
const WhatsAppConversationsPage = React.lazy(() => import('../pages/WhatsAppConversationsPage').then(m => ({ default: m.WhatsAppConversationsPage })));

// Lazy Loaded Catalog Sub-Module Pages
const BrandsPage = React.lazy(() => import('../pages/catalog/CatalogSubPages').then(m => ({ default: m.BrandsPage })));
const CarModelsPage = React.lazy(() => import('../pages/catalog/CatalogSubPages').then(m => ({ default: m.CarModelsPage })));
const BrandTypesPage = React.lazy(() => import('../pages/catalog/CatalogSubPages').then(m => ({ default: m.BrandTypesPage })));
const CarCategoriesPage = React.lazy(() => import('../pages/catalog/CatalogSubPages').then(m => ({ default: m.CarCategoriesPage })));
const CarTypesPage = React.lazy(() => import('../pages/catalog/CatalogSubPages').then(m => ({ default: m.CarTypesPage })));
const SpecsPage = React.lazy(() => import('../pages/catalog/CatalogSubPages').then(m => ({ default: m.SpecsPage })));
const FeaturesPage = React.lazy(() => import('../pages/catalog/CatalogSubPages').then(m => ({ default: m.FeaturesPage })));
const SafetyFeaturesPage = React.lazy(() => import('../pages/catalog/CatalogSubPages').then(m => ({ default: m.SafetyFeaturesPage })));
const OffersManagerPage = React.lazy(() => import('../pages/catalog/CatalogSubPages').then(m => ({ default: m.OffersManagerPage })));

// Lazy Loaded Client Sub-Module Pages
const CalculatorLeadsPage = React.lazy(() => import('../pages/clients/ClientSubPages').then(m => ({ default: m.CalculatorLeadsPage })));
const ContactSourcesPage = React.lazy(() => import('../pages/clients/ClientSubPages').then(m => ({ default: m.ContactSourcesPage })));
const NewsletterSubscribersPage = React.lazy(() => import('../pages/clients/ClientSubPages').then(m => ({ default: m.NewsletterSubscribersPage })));

// Lazy Loaded Sales Sub-Module Pages
const KanbanTrackingPage = React.lazy(() => import('../pages/sales/SalesSubPages').then(m => ({ default: m.KanbanTrackingPage })));
const CalculatorSettingsPage = React.lazy(() => import('../pages/sales/SalesSubPages').then(m => ({ default: m.CalculatorSettingsPage })));

// Lazy Loaded Content Sub-Module Pages
const BlogPostsPage = React.lazy(() => import('../pages/content/ContentSubPages').then(m => ({ default: m.BlogPostsPage })));
const BlogCategoriesPage = React.lazy(() => import('../pages/content/ContentSubPages').then(m => ({ default: m.BlogCategoriesPage })));
const PartnersPage = React.lazy(() => import('../pages/content/ContentSubPages').then(m => ({ default: m.PartnersPage })));
const TestimonialsPage = React.lazy(() => import('../pages/content/ContentSubPages').then(m => ({ default: m.TestimonialsPage })));
const FaqsPage = React.lazy(() => import('../pages/content/ContentSubPages').then(m => ({ default: m.FaqsPage })));
const HeroSlidesPage = React.lazy(() => import('../pages/content/ContentSubPages').then(m => ({ default: m.HeroSlidesPage })));
const LegalPagesManager = React.lazy(() => import('../pages/content/ContentSubPages').then(m => ({ default: m.LegalPagesManager })));

export const AppRoutes: React.FC = () => {
    return (
        <Routes>
            <Route path="/login" element={<LoginPage />} />

            <Route
                path="/"
                element={
                    <RequireAuth>
                        <AdminLayout />
                    </RequireAuth>
                }
            >
                <Route
                    index
                    element={
                        <Suspense fallback={<PageFallback />}>
                            <DashboardPage />
                        </Suspense>
                    }
                />

                {/* Catalog & Fleet */}
                <Route
                    path="cars"
                    element={
                        <Guard permission="manage-cars">
                            <CarsPage />
                        </Guard>
                    }
                />
                <Route
                    path="cars/create"
                    element={
                        <Guard permission="manage-cars">
                            <CarFormPage />
                        </Guard>
                    }
                />
                <Route
                    path="cars/:id/edit"
                    element={
                        <Guard permission="manage-cars">
                            <CarFormPage />
                        </Guard>
                    }
                />
                <Route
                    path="catalog/brands"
                    element={
                        <Guard permission="manage-brands">
                            <BrandsPage />
                        </Guard>
                    }
                />
                <Route
                    path="catalog/models"
                    element={
                        <Guard permission="manage-cars">
                            <CarModelsPage />
                        </Guard>
                    }
                />
                <Route
                    path="catalog/brand-types"
                    element={
                        <Guard permission="manage-brand-types">
                            <BrandTypesPage />
                        </Guard>
                    }
                />
                <Route
                    path="catalog/categories"
                    element={
                        <Guard permission="manage-car-categories">
                            <CarCategoriesPage />
                        </Guard>
                    }
                />
                <Route
                    path="catalog/types"
                    element={
                        <Guard permission="manage-car-types">
                            <CarTypesPage />
                        </Guard>
                    }
                />
                <Route
                    path="catalog/specs"
                    element={
                        <Guard permission="manage-specifications">
                            <SpecsPage />
                        </Guard>
                    }
                />
                <Route
                    path="catalog/features"
                    element={
                        <Guard permission="manage-features">
                            <FeaturesPage />
                        </Guard>
                    }
                />
                <Route
                    path="catalog/safety"
                    element={
                        <Guard permission="manage-safety-features">
                            <SafetyFeaturesPage />
                        </Guard>
                    }
                />
                <Route
                    path="catalog/offers"
                    element={
                        <Guard permission="manage-offers">
                            <OffersManagerPage />
                        </Guard>
                    }
                />

                {/* Clients & Leads */}
                <Route
                    path="leads"
                    element={
                        <Guard permission="manage-leads">
                            <LeadsPage />
                        </Guard>
                    }
                />
                <Route
                    path="leads/calculator"
                    element={
                        <Guard permission="manage-calculator-leads">
                            <CalculatorLeadsPage />
                        </Guard>
                    }
                />
                <Route
                    path="leads/sources"
                    element={
                        <Guard permission="manage-contact-sources">
                            <ContactSourcesPage />
                        </Guard>
                    }
                />
                <Route
                    path="leads/newsletter"
                    element={
                        <Guard permission="manage-newsletter">
                            <NewsletterSubscribersPage />
                        </Guard>
                    }
                />

                {/* Sales & Pipeline */}
                <Route
                    path="bookings"
                    element={
                        <Guard permission="manage-bookings">
                            <BookingsPage group="active" />
                        </Guard>
                    }
                />
                <Route
                    path="sales/bookings"
                    element={
                        <Guard permission="manage-bookings">
                            <BookingsPage group="active" />
                        </Guard>
                    }
                />
                <Route
                    path="sales/bookings/active"
                    element={
                        <Guard permission="manage-bookings">
                            <BookingsPage group="active" />
                        </Guard>
                    }
                />
                <Route
                    path="sales/bookings/pending"
                    element={
                        <Guard permission="manage-bookings">
                            <BookingsPage group="pending" />
                        </Guard>
                    }
                />
                <Route
                    path="sales/bookings/delivered"
                    element={
                        <Guard permission="manage-bookings">
                            <BookingsPage group="delivered" />
                        </Guard>
                    }
                />
                <Route
                    path="sales/bookings/closed"
                    element={
                        <Guard permission="manage-bookings">
                            <BookingsPage group="closed" />
                        </Guard>
                    }
                />
                <Route
                    path="sales/tracking"
                    element={
                        <Guard permission="manage-tracking">
                            <KanbanTrackingPage />
                        </Guard>
                    }
                />
                <Route
                    path="sales/calculator"
                    element={
                        <Guard permission="manage-calculator-settings">
                            <CalculatorSettingsPage />
                        </Guard>
                    }
                />

                {/* Team & Tasks */}
                <Route
                    path="tasks"
                    element={
                        <Guard permission="manage-tasks">
                            <TasksPage />
                        </Guard>
                    }
                />
                <Route
                    path="employees"
                    element={
                        <Guard permission="manage-employees">
                            <EmployeesPage />
                        </Guard>
                    }
                />
                <Route
                    path="roles"
                    element={
                        <Guard permission="manage-roles">
                            <RolesPage />
                        </Guard>
                    }
                />

                {/* Reports */}
                <Route
                    path="reports"
                    element={
                        <Guard permission="manage-reports">
                            <ReportsPage />
                        </Guard>
                    }
                />
                <Route
                    path="reports/:section"
                    element={
                        <Guard permission="manage-reports">
                            <ReportsPage />
                        </Guard>
                    }
                />

                {/* CMS Content */}
                <Route
                    path="content/privacy-policy"
                    element={
                        <Guard permission={['manage-settings', 'manage-designs', 'manage-home-sections']}>
                            <LegalPagesManager defaultTab="privacy" />
                        </Guard>
                    }
                />
                <Route
                    path="content/terms-conditions"
                    element={
                        <Guard permission={['manage-settings', 'manage-designs', 'manage-home-sections']}>
                            <LegalPagesManager defaultTab="terms" />
                        </Guard>
                    }
                />
                <Route
                    path="content/legal-pages"
                    element={
                        <Guard permission={['manage-settings', 'manage-designs', 'manage-home-sections']}>
                            <LegalPagesManager />
                        </Guard>
                    }
                />
                <Route
                    path="content/blog"
                    element={
                        <Guard permission="manage-blog">
                            <BlogPostsPage />
                        </Guard>
                    }
                />
                <Route
                    path="content/blog-categories"
                    element={
                        <Guard permission="manage-blog">
                            <BlogCategoriesPage />
                        </Guard>
                    }
                />
                <Route
                    path="content/partners"
                    element={
                        <Guard permission="manage-partners">
                            <PartnersPage />
                        </Guard>
                    }
                />
                <Route
                    path="content/testimonials"
                    element={
                        <Guard permission="manage-testimonials">
                            <TestimonialsPage />
                        </Guard>
                    }
                />
                <Route
                    path="content/faqs"
                    element={
                        <Guard permission="manage-faqs">
                            <FaqsPage />
                        </Guard>
                    }
                />
                <Route
                    path="content/hero-slides"
                    element={
                        <Guard permission="manage-hero-slides">
                            <HeroSlidesPage />
                        </Guard>
                    }
                />
                <Route
                    path="content/designs"
                    element={
                        <Guard permission="manage-designs">
                            <SettingsPage />
                        </Guard>
                    }
                />
                <Route
                    path="content/promo-cards"
                    element={
                        <Guard permission="manage-promo-cards">
                            <SettingsPage />
                        </Guard>
                    }
                />
                <Route
                    path="content/promo-banners"
                    element={
                        <Guard permission="manage-promo-banners">
                            <SettingsPage />
                        </Guard>
                    }
                />
                <Route
                    path="content/finance-steps"
                    element={
                        <Guard permission="manage-finance-steps">
                            <SettingsPage />
                        </Guard>
                    }
                />
                <Route
                    path="content/budget-ranges"
                    element={
                        <Guard permission="manage-budget-ranges">
                            <SettingsPage />
                        </Guard>
                    }
                />
                <Route
                    path="content/home-sections"
                    element={
                        <Guard permission="manage-home-sections">
                            <SettingsPage />
                        </Guard>
                    }
                />
                <Route
                    path="content/translations"
                    element={
                        <Guard permission="manage-translations">
                            <SettingsPage />
                        </Guard>
                    }
                />

                {/* System Settings & Modules (Admin Only) */}
                <Route
                    path="settings"
                    element={
                        <RequireAdmin>
                            <Suspense fallback={<PageFallback />}>
                                <SettingsPage />
                            </Suspense>
                        </RequireAdmin>
                    }
                />
                <Route
                    path="settings/integrations"
                    element={
                        <RequireAdmin>
                            <Suspense fallback={<PageFallback />}>
                                <SettingsPage />
                            </Suspense>
                        </RequireAdmin>
                    }
                />
                <Route
                    path="modules"
                    element={
                        <RequireAdmin>
                            <Suspense fallback={<PageFallback />}>
                                <ModulesPage />
                            </Suspense>
                        </RequireAdmin>
                    }
                />
                <Route
                    path="updates"
                    element={<Navigate to="/settings?tab=updates" replace />}
                />
                <Route
                    path="ai-assistant"
                    element={
                        <Guard permission="manage-module-ai-assistant">
                            <AiAssistantPage />
                        </Guard>
                    }
                />
                <Route
                    path="whatsapp"
                    element={
                        <RequireAdmin>
                            <Suspense fallback={<PageFallback />}>
                                <WhatsAppPage />
                            </Suspense>
                        </RequireAdmin>
                    }
                />
                <Route
                    path="whatsapp/conversations"
                    element={
                        <Guard permission="manage-module-whatsapp">
                            <WhatsAppConversationsPage />
                        </Guard>
                    }
                />

                <Route path="*" element={<Navigate to="/" replace />} />
            </Route>
        </Routes>
    );
};
