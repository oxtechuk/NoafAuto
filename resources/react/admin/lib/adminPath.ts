const rawBase =
    typeof window !== 'undefined'
        ? (window as unknown as { __ADMIN_PATH__?: string }).__ADMIN_PATH__
        : undefined;

/**
 * Dynamic admin panel base path injected by resources/views/admin.blade.php
 * so changing SITEKIT_ADMIN_PATH in .env updates all routes without rebuilding.
 */
export const ADMIN_BASE = (rawBase || '/nawaf-cp-8492').replace(/\/+$/, '');

/** Build a full browser URL under the configured admin base (for window.location / <a>). */
export const adminUrl = (sub = ''): string => {
    const clean = sub.replace(/^\/+/, '');
    return clean ? `${ADMIN_BASE}/${clean}` : ADMIN_BASE;
};

/** Normalize paths coming from module manifests (e.g. "/admin/ai-assistant" -> "/ai-assistant") for BrowserRouter basename. */
export const stripAdminPrefix = (path: string): string => {
    if (path === '/admin' || path === '/admin/') return '/';
    if (path.startsWith('/admin/')) return path.slice('/admin'.length);
    return path.startsWith('/') ? path : `/${path}`;
};
