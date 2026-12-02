'use client';

import Link from 'next/link';
import { useI18n } from '@/lib/i18n/LocaleProvider';
import { usePlatform } from '@/lib/platform';

export default function Home() {
  const { config, loading } = usePlatform();
  const { t } = useI18n();
  const hero = config?.content.home_hero;

  return (
    <main className="container">
      <div className="card" style={{ padding: 32, marginTop: 40 }}>
        <p className="badge">{config?.clinic_name ?? 'Eye Clinic'}</p>
        <h1 style={{ fontSize: 40, margin: '12px 0 8px' }}>
          {loading ? t('common.loading') : config?.platform_name ?? 'Eye Clinic Management System'}
        </h1>
        <p style={{ color: 'var(--muted)', maxWidth: 720 }}>
          {hero?.body ?? 'Secure clinic operations for appointments, queue, patient records, encounters, and examinations.'}
        </p>
        <div style={{ display: 'flex', gap: 12, marginTop: 24, flexWrap: 'wrap' }}>
          <Link className="btn btn-primary" href="/login">{t('nav.login')}</Link>
          <Link className="btn" href="/book">{t('nav.booking')}</Link>
          <Link className="btn" href="/display">{t('nav.queueDisplay')}</Link>
        </div>
      </div>
    </main>
  );
}
