'use client';
import { useEffect, useState } from 'react';
import StaffShell from '@/features/staff/StaffShell';
import { translateWeekday } from '@/features/staff/labels';
import { api, getErrorMessage } from '@/lib/api';
import { useAuth } from '@/lib/auth';
import { useI18n } from '@/lib/i18n/LocaleProvider';

export default function Settings() {
  const { hasRole } = useAuth();
  const { t } = useI18n();
  const [schedules, setSchedules] = useState<any[]>([]);
  const [closures, setClosures] = useState<any[]>([]);
  const [audits, setAudits] = useState<any[]>([]);
  const [err, setErr] = useState('');

  async function load() {
    try {
      const [s, c, a] = await Promise.all([
        api<any>('/settings/schedules'),
        api<any>('/settings/closures'),
        api<any>('/settings/audit-logs?per_page=20'),
      ]);
      setSchedules(s);
      setClosures(c);
      setAudits(a.data || []);
    } catch (e) {
      setErr(getErrorMessage(e));
    }
  }

  useEffect(() => { if (hasRole('doctor')) void load(); }, [hasRole]);

  if (!hasRole('doctor')) {
    return (
      <StaffShell>
        <div className="card" style={{ padding: 16 }}>{t('staff.receptionist403')}</div>
      </StaffShell>
    );
  }

  return (
    <StaffShell>
      {err && <div className="card" style={{ padding: 12, color: 'var(--danger)', marginBottom: 12 }}>{err}</div>}
      <div className="grid" style={{ gridTemplateColumns: '1fr 1fr' }}>
        <div className="card" style={{ padding: 16 }}>
          <h3 style={{ marginTop: 0 }}>{t('staff.schedules')}</h3>
          <table className="table">
            <thead>
              <tr>
                <th>{t('common.day')}</th>
                <th>{t('common.start')}</th>
                <th>{t('common.end')}</th>
                <th>{t('common.slot')}</th>
              </tr>
            </thead>
            <tbody>
              {schedules.map((s) => (
                <tr key={s.id}>
                  <td>{translateWeekday(t, s.day_of_week)}</td>
                  <td>{String(s.start_time).slice(0, 5)}</td>
                  <td>{String(s.end_time).slice(0, 5)}</td>
                  <td>{t('staff.minutesShort', { count: s.slot_duration_minutes })}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
        <div className="card" style={{ padding: 16 }}>
          <h3 style={{ marginTop: 0 }}>{t('staff.closures')}</h3>
          <table className="table">
            <thead>
              <tr>
                <th>{t('common.date')}</th>
                <th>{t('common.reason')}</th>
              </tr>
            </thead>
            <tbody>
              {closures.map((c) => (
                <tr key={c.id}>
                  <td>{c.date}</td>
                  <td>{c.reason || t('common.unknown')}</td>
                </tr>
              ))}
              {!closures.length && (
                <tr>
                  <td colSpan={2} style={{ color: 'var(--muted)' }}>{t('empty.closures')}</td>
                </tr>
              )}
            </tbody>
          </table>
        </div>
      </div>
      <div className="card" style={{ padding: 16, marginTop: 16 }}>
        <h3 style={{ marginTop: 0 }}>{t('staff.recentAuditLogs')}</h3>
        <table className="table">
          <thead>
            <tr>
              <th>{t('common.time')}</th>
              <th>{t('common.user')}</th>
              <th>{t('common.action')}</th>
              <th>{t('common.target')}</th>
            </tr>
          </thead>
          <tbody>
            {audits.map((a) => (
              <tr key={a.id}>
                <td>{String(a.created_at).replace('T', ' ').slice(0, 16)}</td>
                <td>{a.user?.name || t('staff.system')}</td>
                <td>{a.action}</td>
                <td>
                  {a.auditable_type
                    ? `${a.auditable_type.split('\\').pop()}#${a.auditable_id}`
                    : t('common.unknown')}
                </td>
              </tr>
            ))}
            {!audits.length && (
              <tr>
                <td colSpan={4} style={{ color: 'var(--muted)' }}>{t('empty.auditLogs')}</td>
              </tr>
            )}
          </tbody>
        </table>
      </div>
    </StaffShell>
  );
}
