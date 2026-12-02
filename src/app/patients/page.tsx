import { permanentRedirect } from 'next/navigation';

export default function LegacyPatientsPage() {
  permanentRedirect('/staff/patients');
}
