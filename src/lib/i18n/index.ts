import { ar } from './ar';
import { en } from './en';
import type { Locale, TranslationKey, TranslationVars } from './types';

export * from './types';
export { ar, en };

const dictionaries: Record<Locale, Record<string, unknown>> = {
  ar: ar as unknown as Record<string, unknown>,
  en: en as unknown as Record<string, unknown>,
};

function lookup(dictionary: Record<string, unknown>, key: string): unknown {
  return key.split('.').reduce<unknown>((node, part) => {
    if (node === null || typeof node !== 'object') {
      return undefined;
    }

    return (node as Record<string, unknown>)[part];
  }, dictionary);
}

export function t(locale: Locale, key: TranslationKey, vars?: TranslationVars): string {
  const value = lookup(dictionaries[locale], key);

  if (typeof value !== 'string') {
    return key;
  }

  return value.replace(/\{(\w+)\}/g, (_match, token: string) => String(vars?.[token] ?? ''));
}

export const translate = t;
