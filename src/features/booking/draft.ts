import type { BookingDetails } from './DetailsForm';

export const BOOKING_DRAFT_KEY = 'booking_draft';

export type BookingDraft = {
  service: string;
  date: string;
  slot: string;
  details: BookingDetails;
};

export type BookingReceipt = {
  id: number | string;
  appointment_date: string;
  appointment_time: string;
};

type StoredBookingDraft =
  | { kind: 'draft'; value: BookingDraft }
  | { kind: 'receipt'; value: BookingReceipt };

export function bookingIdentity(details: BookingDetails) {
  return {
    channel: details.email ? 'email' : 'phone',
    full_name: details.full_name,
    phone: details.phone,
    email: details.email || undefined,
    date_of_birth: details.date_of_birth,
    gender: details.gender || undefined,
  };
}

export function saveBookingDraft(draft: BookingDraft): void {
  if (typeof window === 'undefined') return;
  const stored: StoredBookingDraft = { kind: 'draft', value: draft };
  window.sessionStorage.setItem(BOOKING_DRAFT_KEY, JSON.stringify(stored));
}

export function readBookingDraft(): BookingDraft | null {
  if (typeof window === 'undefined') return null;
  const stored = readStoredDraft();
  return stored?.kind === 'draft' ? stored.value : null;
}

export function saveBookingReceipt(receipt: BookingReceipt): void {
  if (typeof window === 'undefined') return;
  const stored: StoredBookingDraft = { kind: 'receipt', value: receipt };
  window.sessionStorage.setItem(BOOKING_DRAFT_KEY, JSON.stringify(stored));
}

export function readBookingReceipt(): BookingReceipt | null {
  if (typeof window === 'undefined') return null;
  const stored = readStoredDraft();
  return stored?.kind === 'receipt' ? stored.value : null;
}

export function clearBookingDraft(): void {
  if (typeof window === 'undefined') return;
  window.sessionStorage.removeItem(BOOKING_DRAFT_KEY);
}

function readStoredDraft(): StoredBookingDraft | null {
  try {
    const raw = window.sessionStorage.getItem(BOOKING_DRAFT_KEY);
    return raw ? JSON.parse(raw) as StoredBookingDraft : null;
  } catch {
    return null;
  }
}
