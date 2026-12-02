'use client';
import { useEffect, useState } from 'react';
import StaffShell from '@/features/staff/StaffShell';
import { api, getErrorMessage } from '@/lib/api';
import { useI18n } from '@/lib/i18n/LocaleProvider';

export default function Dashboard() {
  const { t } = useI18n();
  const [data, setData] = useState<any>(null);
  const [err, setErr] = useState('');

  useEffect(() => {
    api('/dashboard/summary').then(setData).catch((e) => setErr(getErrorMessage(e)));
  }, []);

  return (
    <StaffShell>
      {err && <div className="card" style={{ padding: 16, color: 'var(--danger)' }}>{err}</div>}
      <div className="grid" style={{ gridTemplateColumns: 'repeat(auto-fit,minmax(180px,1fr))' }}>
        {[
          [t('staff.todaysAppointments'), data?.today_appointments],
          [t('staff.waitingQueue'), data?.waiting_now],
          [t('staff.completedToday'), data?.completed_today],
          [t('staff.totalPatients'), data?.total_patients],
        ].map(([label, value]) => (
          <div key={String(label)} className="card" style={{ padding: 20 }}>
            <div style={{ color: 'var(--muted)', fontSize: 13 }}>{label}</div>
            <div style={{ fontSize: 32, fontWeight: 800 }}>{value ?? t('common.unknown')}</div>
          </div>
        ))}
      </div>
      <div className="card" style={{ padding: 20, marginTop: 16 }}>
        <h3 style={{ marginTop: 0 }}>{t('common.status')}</h3>
        <p style={{ color: 'var(--muted)' }}>{t('staff.dashboardIntro')}</p>
      </div>
    </StaffShell>
  );
}
