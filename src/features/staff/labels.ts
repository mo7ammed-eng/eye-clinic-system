import type { TranslationKey, TranslationVars } from '@/lib/i18n/types';

type Translator = (key: TranslationKey, vars?: TranslationVars) => string;

const statusKeys: Record<string, TranslationKey> = {
  pending: 'statusLabels.pending',
  confirmed: 'statusLabels.confirmed',
  checked_in: 'statusLabels.checked_in',
  in_progress: 'statusLabels.in_progress',
  in_consultation: 'statusLabels.in_consultation',
  completed: 'statusLabels.completed',
  cancelled: 'statusLabels.cancelled',
  no_show: 'statusLabels.no_show',
  rescheduled: 'statusLabels.rescheduled',
  waiting: 'statusLabels.waiting',
  called: 'statusLabels.called',
  skipped: 'statusLabels.skipped',
};

const priorityKeys: Record<string, TranslationKey> = {
  normal: 'priorityLabels.normal',
  urgent: 'priorityLabels.urgent',
};

const roleKeys: Record<string, TranslationKey> = {
  doctor: 'staff.roleDoctor',
  receptionist: 'staff.roleReceptionist',
  developer: 'staff.roleDeveloper',
};

const weekdayKeys: Record<string, TranslationKey> = {
  '0': 'staff.weekdays.sunday',
  '1': 'staff.weekdays.monday',
  '2': 'staff.weekdays.tuesday',
  '3': 'staff.weekdays.wednesday',
  '4': 'staff.weekdays.thursday',
  '5': 'staff.weekdays.friday',
  '6': 'staff.weekdays.saturday',
};

function translateValue(
  t: Translator,
  map: Record<string, TranslationKey>,
  value: string | number | null | undefined,
): string {
  if (value === null || value === undefined || value === '') {
    return t('common.unknown');
  }

  const key = map[String(value)];

  return key ? t(key) : String(value);
}

export function translateStatus(t: Translator, value: string | number | null | undefined): string {
  return translateValue(t, statusKeys, value);
}

export function translatePriority(t: Translator, value: string | number | null | undefined): string {
  return translateValue(t, priorityKeys, value);
}

export function translateRole(t: Translator, value: string): string {
  return translateValue(t, roleKeys, value);
}

export function translateRoles(t: Translator, roles: string[]): string {
  return roles.map((role) => translateRole(t, role)).join(', ');
}

export function translateWeekday(t: Translator, value: string | number | null | undefined): string {
  return translateValue(t, weekdayKeys, value);
}
