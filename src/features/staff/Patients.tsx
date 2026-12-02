'use client';
import { useEffect, useState } from 'react';
import StaffShell from '@/features/staff/StaffShell';
import { api, getErrorMessage } from '@/lib/api';
import { useI18n } from '@/lib/i18n/LocaleProvider';

type PatientForm = {
  full_name: string;
  phone: string;
  email: string;
  gender: string;
  date_of_birth: string;
  address: string;
  emergency_contact_name: string;
  emergency_contact_phone: string;
  notes: string;
};

const empty: PatientForm = {
  full_name: '',
  phone: '',
  email: '',
  gender: '',
  date_of_birth: '',
  address: '',
  emergency_contact_name: '',
  emergency_contact_phone: '',
  notes: '',
};

export default function Patients() {
  const { t } = useI18n();
  const [items, setItems] = useState<any[]>([]);
  const [q, setQ] = useState('');
  const [err, setErr] = useState('');
  const [form, setForm] = useState<PatientForm>(empty);
  const [editing, setEditing] = useState<any | null>(null);
  const [editForm, setEditForm] = useState<PatientForm>(empty);
  const [busy, setBusy] = useState(false);

  async function load() {
    try {
      const r = await api<any>(`/patients?search=${encodeURIComponent(q)}`);
      setItems(r.data || []);
    } catch (e) {
      setErr(getErrorMessage(e));
    }
  }

  useEffect(() => { void load(); }, []); // eslint-disable-line react-hooks/exhaustive-deps

  async function create(e: React.FormEvent) {
    e.preventDefault();
    if (busy) return;
    setErr('');
    setBusy(true);
    try {
      await api('/patients', { method: 'POST', body: JSON.stringify(form) });
      setForm(empty);
      await load();
    } catch (e) {
      setErr(getErrorMessage(e));
    } finally {
      setBusy(false);
    }
  }

  function startEdit(p: any) {
    setErr('');
    setEditing(p);
    setEditForm({
      full_name: p.full_name || '',
      phone: p.phone || '',
      email: p.email || '',
      gender: p.gender || '',
      date_of_birth: p.date_of_birth || '',
      address: p.address || '',
      emergency_contact_name: p.emergency_contact_name || '',
      emergency_contact_phone: p.emergency_contact_phone || '',
      notes: p.notes || '',
    });
  }

  async function saveEdit(e: React.FormEvent) {
    e.preventDefault();
    if (!editing || busy) return;
    setErr('');
    setBusy(true);
    try {
      await api(`/patients/${editing.id}`, { method: 'PUT', body: JSON.stringify(editForm) });
      setEditing(null);
      await load();
    } catch (e) {
      setErr(getErrorMessage(e));
    } finally {
      setBusy(false);
    }
  }

  return (
    <StaffShell>
      <div className="grid" style={{ gridTemplateColumns: '1.2fr .8fr' }}>
        <div className="card" style={{ padding: 16 }}>
          <div style={{ display: 'flex', gap: 8, marginBottom: 12 }}>
            <input
              className="input"
              placeholder={t('staff.searchPatientsPlaceholder')}
              value={q}
              onChange={(e) => setQ(e.target.value)}
            />
            <button className="btn" onClick={load}>{t('common.search')}</button>
          </div>
          {err && <div style={{ color: 'var(--danger)', marginBottom: 8 }} role="alert">{err}</div>}
          <table className="table">
            <thead>
              <tr>
                <th>{t('staff.mrn')}</th>
                <th>{t('common.name')}</th>
                <th>{t('common.phone')}</th>
                <th>{t('staff.appointmentsCount')}</th>
                <th>{t('common.actions')}</th>
              </tr>
            </thead>
            <tbody>
              {items.map((p) => (
                <tr key={p.id}>
                  <td>{p.medical_record_number}</td>
                  <td>{p.full_name}</td>
                  <td>{p.phone || t('common.unknown')}</td>
                  <td>{p.appointments_count ?? 0}</td>
                  <td><button className="btn" onClick={() => startEdit(p)}>{t('common.edit')}</button></td>
                </tr>
              ))}
              {!items.length && (
                <tr>
                  <td colSpan={5} style={{ color: 'var(--muted)' }}>{t('empty.patients')}</td>
                </tr>
              )}
            </tbody>
          </table>
        </div>
        <form className="card grid" style={{ padding: 16 }} onSubmit={create}>
          <h3 style={{ margin: 0 }}>{t('staff.addPatient')}</h3>
          <div>
            <label htmlFor="patient-full-name">{t('staff.fullName')}</label>
            <input
              id="patient-full-name"
              className="input"
              value={form.full_name}
              onChange={(e) => setForm({ ...form, full_name: e.target.value })}
              required
            />
          </div>
          <div>
            <label htmlFor="patient-phone">{t('common.phone')}</label>
            <input
              id="patient-phone"
              className="input"
              value={form.phone}
              onChange={(e) => setForm({ ...form, phone: e.target.value })}
            />
          </div>
          <div>
            <label htmlFor="patient-email">{t('common.email')}</label>
            <input
              id="patient-email"
              className="input"
              value={form.email}
              onChange={(e) => setForm({ ...form, email: e.target.value })}
            />
          </div>
          <div>
            <label htmlFor="patient-dob">{t('staff.dateOfBirth')}</label>
            <input
              id="patient-dob"
              className="input"
              type="date"
              value={form.date_of_birth}
              onChange={(e) => setForm({ ...form, date_of_birth: e.target.value })}
            />
          </div>
          <div>
            <label htmlFor="patient-gender">{t('staff.gender')}</label>
            <select
              id="patient-gender"
              className="input"
              value={form.gender}
              onChange={(e) => setForm({ ...form, gender: e.target.value })}
            >
              <option value="">{t('staff.select')}</option>
              <option value="male">{t('staff.male')}</option>
              <option value="female">{t('staff.female')}</option>
              <option value="other">{t('staff.other')}</option>
            </select>
          </div>
          <button className="btn btn-primary" disabled={busy}>
            {busy ? t('staff.saving') : t('staff.createPatient')}
          </button>
        </form>
      </div>

      {editing && (
        <div
          style={{
            position: 'fixed',
            inset: 0,
            background: 'rgba(0,0,0,.35)',
            display: 'flex',
            alignItems: 'center',
            justifyContent: 'center',
            padding: 16,
          }}
          role="dialog"
          aria-modal="true"
        >
          <form
            className="card grid"
            style={{ padding: 16, width: 'min(720px,100%)', maxHeight: '90vh', overflow: 'auto' }}
            onSubmit={saveEdit}
          >
            <h3 style={{ margin: 0 }}>
              {t('staff.editPatient', { reference: editing.medical_record_number || t('common.unknown') })}
            </h3>
            <div className="grid" style={{ gridTemplateColumns: '1fr 1fr' }}>
              <div>
                <label htmlFor="edit-full-name">{t('staff.fullName')}</label>
                <input
                  id="edit-full-name"
                  className="input"
                  value={editForm.full_name}
                  onChange={(e) => setEditForm({ ...editForm, full_name: e.target.value })}
                  required
                />
              </div>
              <div>
                <label htmlFor="edit-phone">{t('common.phone')}</label>
                <input
                  id="edit-phone"
                  className="input"
                  value={editForm.phone}
                  onChange={(e) => setEditForm({ ...editForm, phone: e.target.value })}
                />
              </div>
              <div>
                <label htmlFor="edit-email">{t('common.email')}</label>
                <input
                  id="edit-email"
                  className="input"
                  value={editForm.email}
                  onChange={(e) => setEditForm({ ...editForm, email: e.target.value })}
                />
              </div>
              <div>
                <label htmlFor="edit-dob">{t('staff.dateOfBirth')}</label>
                <input
                  id="edit-dob"
                  className="input"
                  type="date"
                  value={editForm.date_of_birth}
                  onChange={(e) => setEditForm({ ...editForm, date_of_birth: e.target.value })}
                />
              </div>
              <div>
                <label htmlFor="edit-gender">{t('staff.gender')}</label>
                <select
                  id="edit-gender"
                  className="input"
                  value={editForm.gender}
                  onChange={(e) => setEditForm({ ...editForm, gender: e.target.value })}
                >
                  <option value="">{t('staff.select')}</option>
                  <option value="male">{t('staff.male')}</option>
                  <option value="female">{t('staff.female')}</option>
                  <option value="other">{t('staff.other')}</option>
                </select>
              </div>
              <div>
                <label htmlFor="edit-address">{t('staff.address')}</label>
                <input
                  id="edit-address"
                  className="input"
                  value={editForm.address}
                  onChange={(e) => setEditForm({ ...editForm, address: e.target.value })}
                />
              </div>
              <div>
                <label htmlFor="edit-emergency-name">{t('staff.emergencyContact')}</label>
                <input
                  id="edit-emergency-name"
                  className="input"
                  value={editForm.emergency_contact_name}
                  onChange={(e) => setEditForm({ ...editForm, emergency_contact_name: e.target.value })}
                />
              </div>
              <div>
                <label htmlFor="edit-emergency-phone">{t('staff.emergencyPhone')}</label>
                <input
                  id="edit-emergency-phone"
                  className="input"
                  value={editForm.emergency_contact_phone}
                  onChange={(e) => setEditForm({ ...editForm, emergency_contact_phone: e.target.value })}
                />
              </div>
            </div>
            <div>
              <label htmlFor="edit-notes">{t('staff.notes')}</label>
              <textarea
                id="edit-notes"
                className="input"
                value={editForm.notes}
                onChange={(e) => setEditForm({ ...editForm, notes: e.target.value })}
              />
            </div>
            <div style={{ display: 'flex', gap: 8, justifyContent: 'flex-end' }}>
              <button type="button" className="btn" onClick={() => setEditing(null)} disabled={busy}>
                {t('common.cancel')}
              </button>
              <button className="btn btn-primary" disabled={busy}>
                {busy ? t('staff.saving') : t('common.saveChanges')}
              </button>
            </div>
          </form>
        </div>
      )}
    </StaffShell>
  );
}
