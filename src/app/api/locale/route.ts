import { NextResponse } from 'next/server';

export async function POST(request: Request) {
  let locale: 'ar' | 'en' = 'en';

  try {
    const body = (await request.json()) as { locale?: unknown };
    if (body.locale === 'ar' || body.locale === 'en') {
      locale = body.locale;
    }
  } catch {
    locale = 'en';
  }

  const response = NextResponse.json({ locale });
  response.cookies.set({
    name: 'clinic_locale',
    value: locale,
    path: '/',
    maxAge: 60 * 60 * 24 * 365,
    sameSite: 'lax',
  });

  return response;
}
