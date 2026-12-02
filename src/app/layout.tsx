import './globals.css';
import { cookies } from 'next/headers';
import { LanguageSwitcher } from '@/components/LanguageSwitcher';
import { PlatformThemeProvider } from '@/components/PlatformThemeProvider';
import { AuthProvider } from '@/lib/auth';
import { LocaleProvider } from '@/lib/i18n/LocaleProvider';

export const metadata = { title: 'Eye Clinic Management System', description: 'Single-doctor eye clinic operations' };

export default async function RootLayout({ children }: { children: React.ReactNode }) {
  const cookieStore = await cookies();
  const locale = cookieStore.get('clinic_locale')?.value === 'ar' ? 'ar' : 'en';

  return (
    <html lang={locale} dir={locale === 'ar' ? 'rtl' : 'ltr'}>
      <body>
        <LocaleProvider initialLocale={locale}>
          <div className="locale-bar"><LanguageSwitcher /></div>
          <PlatformThemeProvider>
            <AuthProvider>{children}</AuthProvider>
          </PlatformThemeProvider>
        </LocaleProvider>
      </body>
    </html>
  );
}
