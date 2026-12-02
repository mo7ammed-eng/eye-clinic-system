'use client';

import { useEffect, useState } from 'react';
import { useRouter } from 'next/navigation';
import { getErrorMessage } from '@/lib/api';
import { useAuth } from '@/lib/auth';
import { useI18n } from '@/lib/i18n/LocaleProvider';

export default function StaffLoginPage() {
  const [email, setEmail] = useState('doctor@clinic.test');
  const [password, setPassword] = useState('password');
  const [error, setError] = useState('');
  const [busy, setBusy] = useState(false);
  const { user, loading, login, hasRole } = useAuth();
  const { t } = useI18n();
  const router = useRouter();

  useEffect(() => {
    if (!loading && user && hasRole('doctor', 'receptionist')) {
      router.replace('/staff/dashboard');
    }
  }, [loading, user, hasRole, router]);

  async function submit(event: React.FormEvent) {
    event.preventDefault();
    setError('');
    setBusy(true);
    try {
      await login(email, password);
    } catch (cause) {
      setError(getErrorMessage(cause));
    } finally {
      setBusy(false);
    }
  }

  return (
    <main className="container">
      <div className="card" style={{ maxWidth: 480, margin: '40px auto', padding: 24 }}>
        <h1 style={{ marginTop: 0 }}>{t('auth.staffLogin')}</h1>
        <p style={{ color: 'var(--muted)' }}>{t('auth.staffHint')}</p>
        <form onSubmit={submit} className="grid">
          <div>
            <label htmlFor="staff-login-email">{t('common.email')}</label>
            <input id="staff-login-email" className="input" value={email} onChange={(event) => setEmail(event.target.value)} autoComplete="username" />
          </div>
          <div>
            <label htmlFor="staff-login-password">{t('auth.password')}</label>
            <input id="staff-login-password" className="input" type="password" value={password} onChange={(event) => setPassword(event.target.value)} autoComplete="current-password" />
          </div>
          {error && <div style={{ color: 'var(--danger)' }} role="alert">{error}</div>}
          <button className="btn btn-primary" disabled={busy}>{busy ? t('auth.signingIn') : t('auth.signIn')}</button>
        </form>
      </div>
    </main>
  );
}
