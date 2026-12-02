'use client';

import Link from 'next/link';
import { usePathname, useRouter } from 'next/navigation';
import { useEffect } from 'react';
import { LanguageSwitcher } from '@/components/LanguageSwitcher';
import { useAuth } from '@/lib/auth';
import { useI18n } from '@/lib/i18n/LocaleProvider';
import type { TranslationKey } from '@/lib/i18n/types';
import { translateRoles } from '@/features/staff/labels';

const nav: Array<{ href: string; label: TranslationKey; roles: string[] }> = [
  { href: '/staff/dashboard', label: 'nav.dashboard', roles: ['doctor', 'receptionist'] },
  { href: '/staff/patients', label: 'nav.patients', roles: ['doctor', 'receptionist'] },
  { href: '/staff/appointments', label: 'nav.appointments', roles: ['doctor', 'receptionist'] },
  { href: '/staff/queue', label: 'nav.queue', roles: ['doctor', 'receptionist'] },
  { href: '/staff/encounters', label: 'nav.encounters', roles: ['doctor'] },
  { href: '/staff/settings', label: 'nav.settings', roles: ['doctor'] },
  { href: '/staff/profile', label: 'nav.profile', roles: ['doctor', 'receptionist'] },
];

const routeTitles: Record<string, TranslationKey> = Object.fromEntries(
  nav.map((item) => [item.href, item.label]),
);

export default function StaffShell({ children, title }: { children: React.ReactNode; title?: string }) {
  const { user, loading, logout, hasRole } = useAuth();
  const { t } = useI18n();
  const router = useRouter();
  const path = usePathname();
  const isStaff = hasRole('doctor', 'receptionist');

  useEffect(() => {
    if (!loading && (!user || !isStaff)) {
      router.replace('/staff/login');
    }
  }, [loading, user, isStaff, router]);

  if (loading || !user) {
    return <div className="container">{t('common.loading')}</div>;
  }

  if (!isStaff) {
    return <div className="container"><div className="card" style={{ padding: 16 }}>{t('staff.roleRequired')}</div></div>;
  }

  const heading = title ?? t(routeTitles[path] ?? 'staff.title');
  const links = nav.filter((item) => hasRole(...item.roles));

  return (
    <div>
      <header className="staff-header">
        <div className="container staff-header-inner">
          <div>
            <div className="staff-brand">{t('staff.brand')}</div>
            <div className="staff-meta">{user.name} ({translateRoles(t, user.roles)})</div>
          </div>
          <nav className="desktop-nav" aria-label={t('staff.title')}>
            {links.map((item) => (
              <Link
                key={item.href}
                href={item.href}
                className="btn"
                style={{ padding: '8px 10px', background: path === item.href ? '#edf7f6' : '#fff' }}
                aria-current={path === item.href ? 'page' : undefined}
              >
                {t(item.label)}
              </Link>
            ))}
          </nav>
          <div className="staff-actions">
            <LanguageSwitcher compact />
            <span className="staff-meta" title={t('notifications.stub')}>{t('notifications.title')}</span>
            <button className="btn" onClick={async () => { await logout(); router.replace('/staff/login'); }}>
              {t('nav.logout')}
            </button>
          </div>
        </div>
        <div className="container mobile-nav">
          {links.map((item) => (
            <Link
              key={item.href}
              href={item.href}
              className="btn"
              style={{ background: path === item.href ? '#edf7f6' : '#fff' }}
              aria-current={path === item.href ? 'page' : undefined}
            >
              {t(item.label)}
            </Link>
          ))}
        </div>
      </header>
      <main className="container">
        <h1 style={{ margin: '8px 0 16px' }}>{heading}</h1>
        {children}
      </main>
    </div>
  );
}
