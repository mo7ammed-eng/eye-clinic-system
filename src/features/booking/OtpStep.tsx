'use client';

import { useEffect, useState } from 'react';
import type { FormEvent } from 'react';
import Link from 'next/link';
import { useRouter } from 'next/navigation';
import { api, getErrorMessage } from '@/lib/api';
import { useI18n } from '@/lib/i18n/LocaleProvider';
import type { BookingReceipt } from './draft';
import { bookingIdentity, readBookingDraft, saveBookingReceipt } from './draft';

type Draft = NonNullable<ReturnType<typeof readBookingDraft>>;

export function OtpStep() {
  const { t } = useI18n();
  const router = useRouter();
  const [draft, setDraft] = useState<Draft | null>(null);
  const [missing, setMissing] = useState(false);
  const [code, setCode] = useState('');
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState('');

  useEffect(() => {
    const stored = readBookingDraft();
    if (stored) {
      setDraft(stored);
    } else {
      setMissing(true);
    }
  }, []);

  const verify = async (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault();
    if (!draft) return;
    setBusy(true);
    setError('');

    try {
      const verified = await api<{ booking_token: string }>('/public/booking/verify-otp', {
        method: 'POST',
        body: JSON.stringify({ ...bookingIdentity(draft.details), code }),
      });
      const appointment = await api<BookingReceipt>('/appointments/public', {
        method: 'POST',
        body: JSON.stringify({
          booking_token: verified.booking_token,
          phone: draft.details.phone,
          appointment_date: draft.date,
          appointment_time: draft.slot,
          reason: draft.details.reason,
        }),
      });
      saveBookingReceipt({
        id: appointment.id,
        appointment_date: appointment.appointment_date,
        appointment_time: appointment.appointment_time,
      });
      setCode('');
      router.push('/booking/success');
    } catch (err) {
      setError(getErrorMessage(err));
    } finally {
      setBusy(false);
    }
  };

  if (missing) {
    return (
      <section className="booking-card" aria-labelledby="booking-verify-title">
        <h2 id="booking-verify-title">{t('booking.stepVerify')}</h2>
        <p className="booking-error" role="alert">{t('booking.draftMissing')}</p>
        <Link className="btn btn-primary" href="/booking">{t('booking.returnToBooking')}</Link>
      </section>
    );
  }

  return (
    <section className="booking-card" aria-labelledby="booking-verify-title">
      <h2 id="booking-verify-title">{t('booking.confirm')}</h2>
      <p className="booking-notice" role="status">{t('booking.genericOtpMessage')}</p>
      <form className="booking-form" onSubmit={verify}>
        <div className="booking-field">
          <label htmlFor="booking-code">{t('booking.verifyCode')}</label>
          <input
            id="booking-code"
            name="code"
            className="input"
            inputMode="numeric"
            pattern="[0-9]{6}"
            maxLength={6}
            value={code}
            onChange={(event) => setCode(event.target.value)}
            autoComplete="one-time-code"
            required
          />
        </div>
        <button className="btn btn-primary booking-submit" type="submit" disabled={busy || !draft}>
          {busy ? t('common.loading') : t('booking.verifyCode')}
        </button>
      </form>
      {error && <p className="booking-error" role="alert">{error}</p>}
    </section>
  );
}
