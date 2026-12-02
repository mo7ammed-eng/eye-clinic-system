'use client';

import { useEffect, useState } from 'react';
import type { FormEvent } from 'react';
import { useRouter } from 'next/navigation';
import { api, getErrorMessage } from '@/lib/api';
import { useI18n } from '@/lib/i18n/LocaleProvider';
import { DetailsForm } from './DetailsForm';
import type { BookingDetails } from './DetailsForm';
import { SlotPicker } from './SlotPicker';
import { bookingIdentity, clearBookingDraft, saveBookingDraft } from './draft';

const steps = ['stepService', 'stepDate', 'stepSlot', 'stepDetails', 'stepVerify'] as const;
const serviceOptions = ['serviceComprehensive', 'serviceFollowUp', 'serviceOther'] as const;

function defaultBookingDate(): string {
  const date = new Date();
  date.setDate(date.getDate() + 2);
  return date.toISOString().slice(0, 10);
}

export function BookingStepper() {
  const { t } = useI18n();
  const router = useRouter();
  const [stepIndex, setStepIndex] = useState(0);
  const [service, setService] = useState('');
  const [date, setDate] = useState('');
  const [slot, setSlot] = useState('');
  const [details, setDetails] = useState<BookingDetails>({
    full_name: '',
    phone: '',
    email: '',
    date_of_birth: '',
    gender: '',
    reason: '',
  });
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState('');

  useEffect(() => {
    setDate(defaultBookingDate());
    clearBookingDraft();
  }, []);

  const goNext = () => {
    setError('');
    setStepIndex((current) => Math.min(current + 1, steps.length - 1));
  };

  const goBack = () => {
    setError('');
    setStepIndex((current) => Math.max(current - 1, 0));
  };

  const requestOtp = async (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault();
    setBusy(true);
    setError('');

    try {
      await api('/public/booking/request-otp', {
        method: 'POST',
        body: JSON.stringify(bookingIdentity(details)),
      });
      saveBookingDraft({ service, date, slot, details });
      router.push('/booking/verify');
    } catch (err) {
      setError(getErrorMessage(err));
    } finally {
      setBusy(false);
    }
  };

  return (
    <section className="booking-card" aria-labelledby="booking-step-title">
      <nav className="booking-steps" aria-label={t('booking.title')}>
        <ol>
          {steps.map((key, index) => (
            <li key={key} className={index === stepIndex ? 'active' : ''} aria-current={index === stepIndex ? 'step' : undefined}>
              <span aria-hidden="true">{index + 1}</span>
              <span className="booking-step-label">{t(`booking.${key}`)}</span>
            </li>
          ))}
        </ol>
      </nav>

      <div className="booking-step-panel">
        {stepIndex === 0 && (
          <>
            <h2 id="booking-step-title">{t('booking.chooseService')}</h2>
            <div className="booking-service-grid">
              {serviceOptions.map((key) => (
                <button
                  key={key}
                  type="button"
                  className={`booking-service-option${service === key ? ' selected' : ''}`}
                  aria-pressed={service === key}
                  onClick={() => setService(key)}
                >
                  {t(`booking.${key}`)}
                </button>
              ))}
            </div>
            <div className="booking-actions">
              <button type="button" className="btn btn-primary" disabled={!service} onClick={goNext}>{t('common.next')}</button>
            </div>
          </>
        )}

        {stepIndex === 1 && (
          <>
            <h2 id="booking-step-title">{t('booking.chooseDate')}</h2>
            <SlotPicker date={date} slot={slot} showSlots={false} onDateChange={setDate} onSlotChange={setSlot} />
            <div className="booking-actions">
              <button type="button" className="btn" onClick={goBack}>{t('common.back')}</button>
              <button type="button" className="btn btn-primary" disabled={!date} onClick={goNext}>{t('common.next')}</button>
            </div>
          </>
        )}

        {stepIndex === 2 && (
          <>
            <h2 id="booking-step-title">{t('booking.chooseSlot')}</h2>
            <SlotPicker date={date} slot={slot} showSlots onDateChange={setDate} onSlotChange={setSlot} />
            <div className="booking-actions">
              <button type="button" className="btn" onClick={goBack}>{t('common.back')}</button>
              <button type="button" className="btn btn-primary" disabled={!slot} onClick={goNext}>{t('common.next')}</button>
            </div>
          </>
        )}

        {stepIndex === 3 && (
          <>
            <DetailsForm value={details} busy={busy} onChange={setDetails} onSubmit={requestOtp} />
            <div className="booking-actions">
              <button type="button" className="btn" onClick={goBack} disabled={busy}>{t('common.back')}</button>
            </div>
          </>
        )}

        {error && <p className="booking-error" role="alert">{error}</p>}
      </div>
    </section>
  );
}
