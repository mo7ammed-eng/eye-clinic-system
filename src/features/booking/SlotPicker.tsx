'use client';

import { useEffect, useState } from 'react';
import { api, getErrorMessage } from '@/lib/api';
import { useI18n } from '@/lib/i18n/LocaleProvider';

export type Slot = { time: string; available: boolean };

type SlotPickerProps = {
  date: string;
  slot: string;
  showSlots: boolean;
  onDateChange: (date: string) => void;
  onSlotChange: (slot: string) => void;
};

export function SlotPicker({ date, slot, showSlots, onDateChange, onSlotChange }: SlotPickerProps) {
  const { t } = useI18n();
  const [slots, setSlots] = useState<Slot[]>([]);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState('');

  useEffect(() => {
    if (!date) {
      setSlots([]);
      return;
    }

    let active = true;
    setLoading(true);
    setError('');

    api<{ slots: Slot[] }>(`/appointments/availability?date=${encodeURIComponent(date)}`)
      .then((response) => {
        if (active) {
          setSlots(response.slots ?? []);
        }
      })
      .catch((err: unknown) => {
        if (active) {
          setError(getErrorMessage(err));
        }
      })
      .finally(() => {
        if (active) {
          setLoading(false);
        }
      });

    return () => {
      active = false;
    };
  }, [date]);

  return (
    <div className="booking-field-group">
      <div className="booking-field">
        <label htmlFor="booking-date">{t('common.date')}</label>
        <input
          id="booking-date"
          name="date"
          className="input"
          type="date"
          value={date}
          onChange={(event) => {
            onDateChange(event.target.value);
            onSlotChange('');
          }}
        />
      </div>

      {showSlots && (
        <div className="booking-field" aria-busy={loading}>
          <p className="booking-subheading">{t('booking.chooseSlot')}</p>
          {error ? (
            <p className="booking-error" role="alert">{error}</p>
          ) : loading ? (
            <p role="status">{t('common.loading')}</p>
          ) : slots.length === 0 ? (
            <p>{t('empty.slots')}</p>
          ) : (
            <div className="booking-slot-grid">
              {slots.map((item) => (
                <button
                  key={item.time}
                  type="button"
                  className={`booking-slot${slot === item.time ? ' selected' : ''}`}
                  aria-pressed={slot === item.time}
                  disabled={!item.available}
                  onClick={() => onSlotChange(item.time)}
                >
                  {item.time}
                </button>
              ))}
            </div>
          )}
        </div>
      )}
    </div>
  );
}
