import { permanentRedirect } from 'next/navigation';

export default function LegacyAppointmentsPage() {
  permanentRedirect('/staff/appointments');
}
