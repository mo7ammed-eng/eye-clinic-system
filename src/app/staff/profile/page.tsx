'use client';

import { useRouter } from 'next/navigation';
import { translateRoles } from '@/features/staff/labels';
import { useAuth } from '@/lib/auth';
import { useI18n } from '@/lib/i18n/LocaleProvider';

export default function ProfilePage() {
  const { user, loading, logout, hasRole } = useAuth();
  const { t } = useI18n();
  const router = useRouter();

  if (loading || !user) {
    return <div className="container">{t('common.loading')}</div>;
  }

  if (!hasRole('doctor', 'receptionist')) {
    return (
      <div className="container">
        <div className="card" style={{ padding: 16 }}>{t('staff.roleRequired')}</div>
      </div>
    );
  }

  return (
    <main className="container">
      <h1 style={{ margin: '8px 0 16px' }}>{t('nav.profile')}</h1>
      <div className="card" style={{ padding: 20, maxWidth: 520 }}>
        <h2 style={{ marginTop: 0 }}>{user.name}</h2>
        <p style={{ color: 'var(--muted)' }}>{t('staff.profileIntro')}</p>
        <dl>
          <dt style={{ color: 'var(--muted)', fontSize: 13 }}>{t('common.email')}</dt>
          <dd style={{ margin: '4px 0 16px' }}>{user.email}</dd>
          <dt style={{ color: 'var(--muted)', fontSize: 13 }}>{t('staff.rolesLabel')}</dt>
          <dd style={{ margin: '4px 0 20px' }}>{translateRoles(t, user.roles)}</dd>
        </dl>
        <button
          type="button"
          className="btn"
          onClick={async () => {
            await logout();
            router.replace('/staff/login');
          }}
        >
          {t('nav.logout')}
        </button>
      </div>
    </main>
  );
}
