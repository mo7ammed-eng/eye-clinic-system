'use client';

import type { CSSProperties, ReactNode } from 'react';
import { useI18n } from '@/lib/i18n/LocaleProvider';
import { usePlatform } from '@/lib/platform';

export function BookingShell({ children }: { children: ReactNode }) {
  const { config, loading } = usePlatform();
  const { t } = useI18n();

  if (loading) {
    return <main className="booking-shell booking-state">{t('common.loading')}</main>;
  }

  if (!config) {
    return <main className="booking-shell booking-state">{t('errors.requestFailed')}</main>;
  }

  if (!config.features.public_booking) {
    return (
      <main className="booking-shell">
        <div className="booking-layout">
          <header className="booking-header">
            <p className="booking-platform">{config.platform_name}</p>
            <h1>{config.clinic_name}</h1>
          </header>
          <section className="booking-card booking-state-card" role="status">
            <p>{t('booking.featureOff')}</p>
          </section>
        </div>
      </main>
    );
  }

  const style = {
    '--booking-primary': config.colors.primary,
    '--booking-accent': config.colors.accent,
  } as CSSProperties;

  return (
    <main className="booking-shell" style={style}>
      <div className="booking-layout">
        <header className="booking-header">
          <p className="booking-platform">{config.platform_name}</p>
          <h1>{config.clinic_name}</h1>
          <p className="booking-intro">{config.content.booking_intro?.body ?? t('booking.subtitle')}</p>
        </header>
        {children}
      </div>
    </main>
  );
}
