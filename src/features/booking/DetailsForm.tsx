'use client';

import type { ChangeEvent, FormEvent } from 'react';
import { useI18n } from '@/lib/i18n/LocaleProvider';

export type BookingDetails = {
  full_name: string;
  phone: string;
  email: string;
  date_of_birth: string;
  gender: string;
  reason: string;
};

type DetailsFormProps = {
  value: BookingDetails;
  busy: boolean;
  onChange: (value: BookingDetails) => void;
  onSubmit: (event: FormEvent<HTMLFormElement>) => void;
};

export function DetailsForm({ value, busy, onChange, onSubmit }: DetailsFormProps) {
  const { t } = useI18n();
  const update = (field: keyof BookingDetails) => (event: ChangeEvent<HTMLInputElement | HTMLSelectElement>) => {
    onChange({ ...value, [field]: event.target.value });
  };

  return (
    <form className="booking-form" onSubmit={onSubmit}>
      <h2 id="booking-step-title">{t('booking.enterDetails')}</h2>
      <p className="booking-note">{t('booking.privacyNote')}</p>

      <div className="booking-field">
        <label htmlFor="booking-name">{t('staff.fullName')}</label>
        <input id="booking-name" name="full_name" className="input" value={value.full_name} onChange={update('full_name')} autoComplete="name" required />
      </div>

      <div className="booking-field">
        <label htmlFor="booking-phone">{t('common.phone')}</label>
        <input id="booking-phone" name="phone" className="input" type="tel" inputMode="tel" value={value.phone} onChange={update('phone')} autoComplete="tel" required />
      </div>

      <div className="booking-field">
        <label htmlFor="booking-email">{t('common.email')}</label>
        <input id="booking-email" name="email" className="input" type="email" value={value.email} onChange={update('email')} autoComplete="email" />
      </div>

      <div className="booking-field">
        <label htmlFor="booking-dob">{t('staff.dateOfBirth')}</label>
        <input id="booking-dob" name="date_of_birth" className="input" type="date" value={value.date_of_birth} onChange={update('date_of_birth')} required />
      </div>

      <div className="booking-field">
        <label htmlFor="booking-gender">{t('staff.gender')}</label>
        <select id="booking-gender" name="gender" className="input" value={value.gender} onChange={update('gender')}>
          <option value="">{t('staff.select')}</option>
          <option value="male">{t('staff.male')}</option>
          <option value="female">{t('staff.female')}</option>
          <option value="other">{t('staff.other')}</option>
        </select>
      </div>

      <div className="booking-field">
        <label htmlFor="booking-reason">{t('common.reason')}</label>
        <input id="booking-reason" name="reason" className="input" value={value.reason} onChange={update('reason')} />
      </div>

      <button className="btn btn-primary booking-submit" type="submit" disabled={busy}>
        {busy ? t('common.loading') : t('booking.requestCode')}
      </button>
    </form>
  );
}
