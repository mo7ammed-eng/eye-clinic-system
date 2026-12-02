import { permanentRedirect } from 'next/navigation';

export default function StaffIndex() {
  permanentRedirect('/staff/dashboard');
}
