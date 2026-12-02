'use client';

import { useEffect } from 'react';
import { usePathname, useRouter } from 'next/navigation';
import { useAuth } from '@/lib/auth';
import { useI18n } from '@/lib/i18n/LocaleProvider';

export default function StaffGuard({ children }: { children: React.ReactNode }) {
  const { user, loading, hasRole } = useAuth();
  const { t } = useI18n();
  const router = useRouter();
  const path = usePathname();
  const isStaff = hasRole('doctor', 'receptionist');
  const isLoginPage = path === '/staff/login';

  useEffect(() => {
    if (!loading && !user && !isLoginPage) {
      router.replace('/staff/login');
    }
  }, [loading, user, isLoginPage, router]);

  if (isLoginPage) {
    return <>{children}</>;
  }

  if (loading || !user) {
    return <div className="container">{t('common.loading')}</div>;
  }

  if (!isStaff) {
    return <div className="container"><div className="card" style={{ padding: 16 }}>{t('staff.roleRequired')}</div></div>;
  }

  return <>{children}</>;
}
