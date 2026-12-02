'use client';

import { useEffect, useState } from 'react';
import Link from 'next/link';
import { useI18n } from '@/lib/i18n/LocaleProvider';
import type { BookingReceipt } from './draft';
import { clearBookingDraft, readBookingReceipt } from './draft';

export function Success() {
  const { t } = useI18n();
  const [receipt, setReceipt] = useState<BookingReceipt | null>(null);
  const [missing, setMissing] = useState(false);

  useEffect(() => {
    const stored = readBookingReceipt();
    if (stored) {
      setReceipt(stored);
    } else {
      setMissing(true);
    }
    clearBookingDraft();
  }, []);

  if (missing) {
    return (
      <section className="booking-card" aria-labelledby="booking-success-title">
        <h2 id="booking-success-title">{t('booking.successTitle')}</h2>
        <p className="booking-error" role="alert">{t('booking.receiptMissing')}</p>
        <Link className="btn btn-primary" href="/booking">{t('booking.returnToBooking')}</Link>
      </section>
    );
  }

  return (
    <section className="booking-card" aria-labelledby="booking-success-title">
      <h2 id="booking-success-title">{t('booking.successTitle')}</h2>
      <p role="status">{t('booking.successBody')}</p>
      {receipt && (
        <dl className="booking-receipt">
          <dt>{t('booking.reference')}</dt>
          <dd>{receipt.id}</dd>
          <dt>{t('booking.appointmentTime')}</dt>
          <dd>{`${receipt.appointment_date} ${receipt.appointment_time.slice(0, 5)}`}</dd>
        </dl>
      )}
    </section>
  );
}
