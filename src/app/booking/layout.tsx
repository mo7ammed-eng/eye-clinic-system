import type { ReactNode } from 'react';
import { BookingShell } from '@/features/booking/BookingShell';

export default function BookingLayout({ children }: { children: ReactNode }) {
  return <BookingShell>{children}</BookingShell>;
}
