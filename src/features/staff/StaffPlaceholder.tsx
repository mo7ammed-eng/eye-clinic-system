'use client';

import { useI18n } from '@/lib/i18n/LocaleProvider';
import type { TranslationKey } from '@/lib/i18n/types';

export default function StaffPlaceholder({ messageKey }: { messageKey: TranslationKey }) {
  const { t } = useI18n();

  return (
    <div className="card" style={{ padding: 20 }}>
      <p style={{ color: 'var(--muted)' }}>{t(messageKey)}</p>
      <span className="badge">{t('common.notImplemented')}</span>
    </div>
  );
}
