'use client';
import { useEffect, useState } from 'react';
import StaffShell from '@/features/staff/StaffShell';
import { api, getErrorMessage } from '@/lib/api';
import { useAuth } from '@/lib/auth';
import { useI18n } from '@/lib/i18n/LocaleProvider';

export default function Encounters() {
  const { hasRole } = useAuth();
  const { t } = useI18n();
  const [patients, setPatients] = useState<any[]>([]);
  const [items, setItems] = useState<any[]>([]);
  const [err, setErr] = useState('');
  const [form, setForm] = useState<any>({
    patient_id: '',
    visited_at: new Date().toISOString().slice(0, 16),
    chief_complaint: '',
    diagnosis: '',
    plan: '',
    notes: '',
    eye_examination: {
      visual_acuity_od: '',
      visual_acuity_os: '',
      iop_od: '',
      iop_os: '',
      notes: '',
    },
    prescription: {
      instructions: '',
      items: [{ name: '', dosage: '', frequency: '', duration: '' }],
    },
  });

  async function load() {
    try {
      const [p, e] = await Promise.all([
        api<any>('/patients?per_page=100'),
        api<any>('/encounters?per_page=20'),
      ]);
      setPatients(p.data || []);
      setItems(e.data || []);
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
        <form
          className="card grid"
          style={{ padding: 16 }}
          onSubmit={async (e) => {
            e.preventDefault();
            setErr('');
            try {
              await api('/encounters', {
                method: 'POST',
                body: JSON.stringify({
                  ...form,
                  patient_id: Number(form.patient_id),
                  prescription: {
                    ...form.prescription,
                    items: form.prescription.items.filter((i: any) => i.name),
                  },
                }),
              });
              await load();
            } catch (e) {
              setErr(getErrorMessage(e));
            }
          }}
        >
          <h3 style={{ margin: 0 }}>{t('staff.newEncounter')}</h3>
          <div>
            <label htmlFor="enc-patient">{t('common.patient')}</label>
            <select
              id="enc-patient"
              className="input"
              value={form.patient_id}
              onChange={(e) => setForm({ ...form, patient_id: e.target.value })}
              required
            >
              <option value="">{t('staff.select')}</option>
              {patients.map((p) => <option key={p.id} value={p.id}>{p.full_name}</option>)}
            </select>
          </div>
          <div>
            <label htmlFor="enc-visited">{t('staff.visitedAt')}</label>
            <input
              id="enc-visited"
              className="input"
              type="datetime-local"
              value={form.visited_at}
              onChange={(e) => setForm({ ...form, visited_at: e.target.value })}
              required
            />
          </div>
          <div>
            <label htmlFor="enc-complaint">{t('staff.chiefComplaint')}</label>
            <textarea
              id="enc-complaint"
              className="input"
              value={form.chief_complaint}
              onChange={(e) => setForm({ ...form, chief_complaint: e.target.value })}
            />
          </div>
          <div className="grid" style={{ gridTemplateColumns: '1fr 1fr' }}>
            <div>
              <label htmlFor="enc-va-od">{t('staff.vaOd')}</label>
              <input
                id="enc-va-od"
                className="input"
                value={form.eye_examination.visual_acuity_od}
                onChange={(e) => setForm({
                  ...form,
                  eye_examination: { ...form.eye_examination, visual_acuity_od: e.target.value },
                })}
              />
            </div>
            <div>
              <label htmlFor="enc-va-os">{t('staff.vaOs')}</label>
              <input
                id="enc-va-os"
                className="input"
                value={form.eye_examination.visual_acuity_os}
                onChange={(e) => setForm({
                  ...form,
                  eye_examination: { ...form.eye_examination, visual_acuity_os: e.target.value },
                })}
              />
            </div>
          </div>
          <div className="grid" style={{ gridTemplateColumns: '1fr 1fr' }}>
            <div>
              <label htmlFor="enc-iop-od">{t('staff.iopOd')}</label>
              <input
                id="enc-iop-od"
                className="input"
                value={form.eye_examination.iop_od}
                onChange={(e) => setForm({
                  ...form,
                  eye_examination: { ...form.eye_examination, iop_od: e.target.value },
                })}
              />
            </div>
            <div>
              <label htmlFor="enc-iop-os">{t('staff.iopOs')}</label>
              <input
                id="enc-iop-os"
                className="input"
                value={form.eye_examination.iop_os}
                onChange={(e) => setForm({
                  ...form,
                  eye_examination: { ...form.eye_examination, iop_os: e.target.value },
                })}
              />
            </div>
          </div>
          <div>
            <label htmlFor="enc-diagnosis">{t('staff.diagnosis')}</label>
            <textarea
              id="enc-diagnosis"
              className="input"
              value={form.diagnosis}
              onChange={(e) => setForm({ ...form, diagnosis: e.target.value })}
            />
          </div>
          <div>
            <label htmlFor="enc-plan">{t('staff.plan')}</label>
            <textarea
              id="enc-plan"
              className="input"
              value={form.plan}
              onChange={(e) => setForm({ ...form, plan: e.target.value })}
            />
          </div>
          <div>
            <label htmlFor="enc-rx-name">{t('staff.prescriptionItem')}</label>
            <input
              id="enc-rx-name"
              className="input"
              placeholder={t('staff.medicationName')}
              value={form.prescription.items[0].name}
              onChange={(e) => setForm({
                ...form,
                prescription: {
                  ...form.prescription,
                  items: [{ ...form.prescription.items[0], name: e.target.value }],
                },
              })}
            />
          </div>
          <button className="btn btn-primary">{t('staff.saveEncounter')}</button>
        </form>
        <div className="card" style={{ padding: 16 }}>
          <h3 style={{ marginTop: 0 }}>{t('staff.recentEncounters')}</h3>
          <table className="table">
            <thead>
              <tr>
                <th>{t('common.date')}</th>
                <th>{t('common.patient')}</th>
                <th>{t('staff.diagnosis')}</th>
              </tr>
            </thead>
            <tbody>
              {items.map((i) => (
                <tr key={i.id}>
                  <td>{String(i.visited_at).replace('T', ' ').slice(0, 16)}</td>
                  <td>{i.patient?.full_name}</td>
                  <td>{i.diagnosis || t('common.unknown')}</td>
                </tr>
              ))}
              {!items.length && (
                <tr>
                  <td colSpan={3} style={{ color: 'var(--muted)' }}>{t('empty.encounters')}</td>
                </tr>
              )}
            </tbody>
          </table>
        </div>
      </div>
    </StaffShell>
  );
}
