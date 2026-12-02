'use client';
import { useEffect, useState } from 'react';
import StaffShell from '@/features/staff/StaffShell';
import { translateStatus } from '@/features/staff/labels';
import { api, getErrorMessage } from '@/lib/api';
import { useI18n } from '@/lib/i18n/LocaleProvider';

export default function Appointments() {
  const { t } = useI18n();
  const [date, setDate] = useState(new Date().toISOString().slice(0, 10));
  const [items, setItems] = useState<any[]>([]);
  const [patients, setPatients] = useState<any[]>([]);
  const [slots, setSlots] = useState<any[]>([]);
  const [err, setErr] = useState('');
  const [form, setForm] = useState({ patient_id: '', appointment_time: '', reason: '', duration_minutes: 20 });

  async function load() {
    try {
      const [a, p, s] = await Promise.all([
        api<any>(`/appointments?date=${date}`),
        api<any>('/patients?per_page=100'),
        api<any>(`/appointments/availability?date=${date}`),
      ]);
      setItems(a.data || []);
      setPatients(p.data || []);
      setSlots(s.slots || []);
    } catch (e) {
      setErr(getErrorMessage(e));
    }
  }

  useEffect(() => { void load(); }, [date]); // eslint-disable-line react-hooks/exhaustive-deps

  return (
    <StaffShell>
      {err && <div className="card" style={{ padding: 12, color: 'var(--danger)', marginBottom: 12 }}>{err}</div>}
      <div className="grid" style={{ gridTemplateColumns: '1.3fr .7fr' }}>
        <div className="card" style={{ padding: 16 }}>
          <div style={{ display: 'flex', gap: 8, marginBottom: 12 }}>
            <input className="input" type="date" value={date} onChange={(e) => setDate(e.target.value)} />
            <button className="btn" onClick={load}>{t('staff.refresh')}</button>
          </div>
          <table className="table">
            <thead>
              <tr>
                <th>{t('common.time')}</th>
                <th>{t('common.patient')}</th>
                <th>{t('common.status')}</th>
                <th>{t('common.actions')}</th>
              </tr>
            </thead>
            <tbody>
              {items.map((a) => (
                <tr key={a.id}>
                  <td>{String(a.appointment_time).slice(0, 5)}</td>
                  <td>{a.patient?.full_name}</td>
                  <td><span className="badge">{translateStatus(t, a.status)}</span></td>
                  <td style={{ display: 'flex', gap: 6, flexWrap: 'wrap' }}>
                    <button
                      className="btn"
                      onClick={async () => {
                        try {
                          await api(`/appointments/${a.id}/check-in`, { method: 'POST' });
                          await load();
                        } catch (e) {
                          setErr(getErrorMessage(e));
                        }
                      }}
                    >
                      {t('staff.checkIn')}
                    </button>
                    <button
                      className="btn btn-danger"
                      onClick={async () => {
                        if (!confirm(t('staff.confirmCancelAppointment'))) return;
                        try {
                          await api(`/appointments/${a.id}/cancel`, {
                            method: 'POST',
                            body: JSON.stringify({ reason: t('staff.cancelReason') }),
                          });
                          await load();
                        } catch (e) {
                          setErr(getErrorMessage(e));
                        }
                      }}
                    >
                      {t('staff.cancel')}
                    </button>
                  </td>
                </tr>
              ))}
              {!items.length && (
                <tr>
                  <td colSpan={4} style={{ color: 'var(--muted)' }}>{t('empty.appointments')}</td>
                </tr>
              )}
            </tbody>
          </table>
        </div>
        <form
          className="card grid"
          style={{ padding: 16 }}
          onSubmit={async (e) => {
            e.preventDefault();
            setErr('');
            try {
              await api('/appointments', {
                method: 'POST',
                body: JSON.stringify({
                  patient_id: Number(form.patient_id),
                  appointment_date: date,
                  appointment_time: form.appointment_time,
                  duration_minutes: Number(form.duration_minutes),
                  reason: form.reason,
                  source: 'reception',
                  status: 'confirmed',
                }),
              });
              setForm({ patient_id: '', appointment_time: '', reason: '', duration_minutes: 20 });
              await load();
            } catch (e) {
              setErr(getErrorMessage(e));
            }
          }}
        >
          <h3 style={{ margin: 0 }}>{t('staff.newAppointment')}</h3>
          <div>
            <label htmlFor="appt-patient">{t('common.patient')}</label>
            <select
              id="appt-patient"
              className="input"
              value={form.patient_id}
              onChange={(e) => setForm({ ...form, patient_id: e.target.value })}
              required
            >
              <option value="">{t('staff.selectPatient')}</option>
              {patients.map((p) => (
                <option key={p.id} value={p.id}>
                  {p.full_name} ({p.medical_record_number})
                </option>
              ))}
            </select>
          </div>
          <div>
            <label htmlFor="appt-time">{t('staff.timeSlot')}</label>
            <select
              id="appt-time"
              className="input"
              value={form.appointment_time}
              onChange={(e) => setForm({ ...form, appointment_time: e.target.value })}
              required
            >
              <option value="">{t('staff.selectSlot')}</option>
              {slots.filter((s) => s.available).map((s) => (
                <option key={s.time} value={s.time}>{s.time}</option>
              ))}
            </select>
          </div>
          <div>
            <label htmlFor="appt-reason">{t('common.reason')}</label>
            <input
              id="appt-reason"
              className="input"
              value={form.reason}
              onChange={(e) => setForm({ ...form, reason: e.target.value })}
            />
          </div>
          <button className="btn btn-primary">{t('staff.create')}</button>
        </form>
      </div>
    </StaffShell>
  );
}
