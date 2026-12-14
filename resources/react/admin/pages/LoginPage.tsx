import React, { useEffect, useState } from 'react';
import { useNavigate } from 'react-router-dom';
import { useTranslation } from 'react-i18next';
import { useAuth } from '../context/AuthContext';
import { switchAdminLanguage } from '../../i18n';
import { Button } from '../../shared/components/ui/Button';
import { Input } from '../../shared/components/ui/Input';
import { LogIn, ShieldAlert } from 'lucide-react';

export const LoginPage: React.FC = () => {
    const { t, i18n } = useTranslation('admin');
    const isEn = i18n.language === 'en';
    const { login } = useAuth();
    const navigate = useNavigate();

    const [username, setUsername] = useState('');
    const [password, setPassword] = useState('');
    const [error, setError] = useState<string | null>(null);
    const [loading, setLoading] = useState(false);
    const [lockoutSeconds, setLockoutSeconds] = useState(0);

    useEffect(() => {
        if (lockoutSeconds <= 0) return;
        const timer = window.setInterval(() => {
            setLockoutSeconds((s) => (s > 1 ? s - 1 : 0));
        }, 1000);
        return () => window.clearInterval(timer);
    }, [lockoutSeconds]);

    const handleSubmit = async (e: React.FormEvent) => {
        e.preventDefault();
        if (lockoutSeconds > 0) return;
        setError(null);
        setLoading(true);

        try {
            await login({ username, password });
            navigate('/');
        } catch (err: any) {
            if (err.response?.status === 429) {
                const retryHeader = Number(err.response?.headers?.['retry-after'] ?? 0);
                const retryBody = Number(err.response?.data?.retry_after ?? 0);
                const waitSec = Math.max(1, retryBody || retryHeader || 900);
                setLockoutSeconds(waitSec);
                setError(
                    err.response?.data?.message ||
                        (isEn
                            ? 'Too many failed login attempts. Please wait before trying again.'
                            : 'تم تجاوز الحد المسموح لمحاولات كلمة المرور. يرجى الانتظار قبل المحاولة مجدداً.')
                );
            } else {
                setError(err.response?.data?.message || t('login.error_invalid'));
            }
        } finally {
            setLoading(false);
        }
    };

    // Dynamic Admin Branding Settings from backend window injection
    const adminSettings =
        typeof window !== 'undefined'
            ? (window as any).__ADMIN_SETTINGS__ || {}
            : {};

    const bgImage = adminSettings.login_bg || null;
    const logoSrc = adminSettings.login_logo || adminSettings.site_logo || '/images/logo.png';

    // Title and Subtitle handling:
    // If user saved custom settings:
    //   - If they wrote title/subtitle: show them.
    //   - If they left them blank: show NO text (logo only).
    // If never configured (initial default state): show default text.
    const hasCustomSetting = adminSettings.has_title_setting;
    const title = hasCustomSetting
        ? (adminSettings.login_title?.trim() || null)
        : t('login.default_title');
    const subtitle = hasCustomSetting
        ? (adminSettings.login_subtitle?.trim() || null)
        : t('login.default_subtitle');
    const hasText = Boolean(title || subtitle);

    return (
        <div
            className="min-h-screen relative flex items-center justify-center p-4 bg-cover bg-center bg-no-repeat transition-all duration-300"
            style={{
                backgroundImage: bgImage ? `url(${bgImage})` : undefined,
                backgroundColor: !bgImage ? 'var(--tenant-sidebar-bg)' : undefined,
            }}
            dir={isEn ? 'ltr' : 'rtl'}
        >
            {/* Language Switcher on Login */}
            <button
                type="button"
                onClick={() => switchAdminLanguage(isEn ? 'ar' : 'en')}
                className="fixed top-4 end-4 z-20 inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-white/90 hover:bg-white text-slate-800 text-xs font-semibold shadow-md transition-all"
            >
                <span className="text-base leading-none">{isEn ? '🇸🇦' : '🇺🇸'}</span>
                <span>{isEn ? 'العربية' : 'English'}</span>
            </button>
            {/* Dark blur overlay when custom background image is applied */}
            {bgImage && (
                <div className="absolute inset-0 bg-slate-950/60 backdrop-blur-[2px]" />
            )}

            <div className="relative z-10 w-full max-w-md bg-[var(--surface-primary)] rounded-[var(--radius-xl)] shadow-2xl overflow-hidden border border-white/10 backdrop-blur-md">
                <div className="p-8 text-center bg-[var(--tenant-primary)] text-white transition-all">
                    <img
                        src={logoSrc}
                        alt={t('login.logo_alt')}
                        className={`${hasText ? 'h-20 max-h-20' : 'h-28 max-h-28'} w-auto mx-auto ${hasText ? 'mb-4' : 'mb-2'} object-contain drop-shadow-md transition-all`}
                        onError={(e) => {
                            const target = e.currentTarget;
                            if (!target.src.includes('/images/logo.png')) {
                                target.src = '/images/logo.png';
                            }
                        }}
                    />
                    {title && (
                        <h1 className="text-xl font-bold tracking-tight">{title}</h1>
                    )}
                    {subtitle && (
                        <p className="text-xs text-white/80 mt-1">{subtitle}</p>
                    )}
                </div>

                <form onSubmit={handleSubmit} className="p-8 space-y-5 bg-white">
                    {error && (
                        <div className="p-3.5 rounded-[var(--radius-md)] bg-[var(--status-danger-bg)] border border-[var(--status-danger)]/20 text-xs text-[var(--status-danger)] font-medium space-y-1">
                            <div className="flex items-start gap-2">
                                {lockoutSeconds > 0 && <ShieldAlert className="h-4 w-4 shrink-0 mt-0.5" />}
                                <span>{error}</span>
                            </div>
                            {lockoutSeconds > 0 && (
                                <p className="text-[11px] font-bold opacity-90">
                                    {isEn
                                        ? `Try again in ${Math.floor(lockoutSeconds / 60)}:${String(lockoutSeconds % 60).padStart(2, '0')}`
                                        : `يمكنك المحاولة مرة أخرى بعد ${Math.floor(lockoutSeconds / 60)}:${String(lockoutSeconds % 60).padStart(2, '0')}`}
                                </p>
                            )}
                        </div>
                    )}

                    <Input
                        label={t('login.username_label')}
                        type="text"
                        placeholder={t('login.username_placeholder')}
                        value={username}
                        onChange={(e) => setUsername(e.target.value)}
                        required
                    />

                    <Input
                        label={t('login.password_label')}
                        type="password"
                        placeholder="••••••••"
                        value={password}
                        onChange={(e) => setPassword(e.target.value)}
                        required
                    />

                    <Button type="submit" variant="primary" loading={loading} disabled={lockoutSeconds > 0} className="w-full mt-2">
                        <LogIn className="h-4 w-4 me-2" />
                        {lockoutSeconds > 0
                            ? (isEn ? 'Temporarily Locked' : 'مقفل مؤقتاً')
                            : t('login.submit')}
                    </Button>
                </form>
            </div>
        </div>
    );
};
