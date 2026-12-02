'use client';

import { useI18n } from '@/lib/i18n/LocaleProvider';

export default function BookingStatusPage() {
  const { t } = useI18n();

  return (
    <section className="booking-card" aria-labelledby="booking-status-title">
      <h2 id="booking-status-title">{t('booking.statusTitle')}</h2>
      <p className="booking-note">{t('booking.statusNotImplemented')}</p>
    </section>
  );
}
