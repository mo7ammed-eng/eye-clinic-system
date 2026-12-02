'use client';
import { useEffect, useState } from 'react';
import StaffShell from '@/features/staff/StaffShell';
import { translatePriority, translateStatus } from '@/features/staff/labels';
import { api, getErrorMessage } from '@/lib/api';
import { useI18n } from '@/lib/i18n/LocaleProvider';

export default function Queue() {
  const { t } = useI18n();
  const [entries, setEntries] = useState<any[]>([]);
  const [patients, setPatients] = useState<any[]>([]);
  const [patientId, setPatientId] = useState('');
  const [err, setErr] = useState('');
  const [busyKey, setBusyKey] = useState<string | null>(null);

  async function load() {
    try {
      const [q, p] = await Promise.all([api<any>('/queue'), api<any>('/patients?per_page=100')]);
      setEntries(q.entries || []);
      setPatients(p.data || []);
    } catch (e) {
      setErr(getErrorMessage(e));
    }
  }

  useEffect(() => {
    void load();
    const timer = setInterval(() => { void load(); }, 10000);
    return () => clearInterval(timer);
  }, []);

  async function action(key: string, path: string, body?: any) {
    if (busyKey) return;
    setErr('');
    setBusyKey(key);
    try {
      await api(path, { method: 'POST', body: body ? JSON.stringify(body) : undefined });
      await load();
    } catch (e) {
      setErr(getErrorMessage(e));
      await load();
    } finally {
      setBusyKey(null);
    }
  }

  const canStart = (s: string) => s === 'called';
  const canComplete = (s: string) => s === 'in_consultation' || s === 'called';
  const canSkip = (s: string) => s === 'waiting' || s === 'called';

  return (
    <StaffShell>
      {err && <div className="card" style={{ padding: 12, color: 'var(--danger)', marginBottom: 12 }} role="alert">{err}</div>}
      <div className="card" style={{ padding: 16, marginBottom: 16, display: 'flex', gap: 8, flexWrap: 'wrap' }}>
        <label htmlFor="queue-patient" style={{ display: 'none' }}>{t('common.patient')}</label>
        <select
          id="queue-patient"
          className="input"
          style={{ maxWidth: 320 }}
          value={patientId}
          onChange={(e) => setPatientId(e.target.value)}
        >
          <option value="">{t('staff.selectPatientForWalkIn')}</option>
          {patients.map((p) => <option key={p.id} value={p.id}>{p.full_name}</option>)}
        </select>
        <button
          className="btn btn-primary"
          disabled={!patientId || busyKey === 'checkin'}
          onClick={() => patientId && action('checkin', '/queue/check-in', {
            patient_id: Number(patientId),
            priority: 'normal',
          })}
        >
          {busyKey === 'checkin' ? t('staff.checkingIn') : t('staff.checkIn')}
        </button>
        <button className="btn" disabled={busyKey === 'next'} onClick={() => action('next', '/queue/call-next')}>
          {busyKey === 'next' ? t('staff.calling') : t('staff.callNext')}
        </button>
      </div>
      <div className="card" style={{ padding: 16 }}>
        <table className="table">
          <thead>
            <tr>
              <th>#</th>
              <th>{t('common.patient')}</th>
              <th>{t('common.status')}</th>
              <th>{t('common.priority')}</th>
              <th>{t('common.actions')}</th>
            </tr>
          </thead>
          <tbody>
            {entries.map((entry) => (
              <tr key={entry.id}>
                <td>{entry.queue_number}</td>
                <td>{entry.patient?.full_name}</td>
                <td><span className="badge">{translateStatus(t, entry.status)}</span></td>
                <td>{translatePriority(t, entry.priority)}</td>
                <td style={{ display: 'flex', gap: 6, flexWrap: 'wrap' }}>
                  <button
                    className="btn"
                    disabled={!canStart(entry.status) || busyKey === `start-${entry.id}`}
                    onClick={() => action(`start-${entry.id}`, `/queue/${entry.id}/start`)}
                  >
                    {busyKey === `start-${entry.id}` ? t('staff.starting') : t('staff.start')}
                  </button>
                  <button
                    className="btn"
                    disabled={!canComplete(entry.status) || busyKey === `complete-${entry.id}`}
                    onClick={() => action(`complete-${entry.id}`, `/queue/${entry.id}/complete`)}
                  >
                    {busyKey === `complete-${entry.id}` ? t('staff.completing') : t('staff.complete')}
                  </button>
                  <button
                    className="btn btn-danger"
                    disabled={!canSkip(entry.status) || busyKey === `skip-${entry.id}`}
                    onClick={() => action(`skip-${entry.id}`, `/queue/${entry.id}/skip`, {
                      reason: t('staff.skipReason'),
                    })}
                  >
                    {busyKey === `skip-${entry.id}` ? t('staff.skipping') : t('staff.skip')}
                  </button>
                </td>
              </tr>
            ))}
            {!entries.length && (
              <tr>
                <td colSpan={5} style={{ color: 'var(--muted)' }}>{t('empty.queue')}</td>
              </tr>
            )}
          </tbody>
        </table>
      </div>
    </StaffShell>
  );
}
