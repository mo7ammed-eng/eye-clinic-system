import { permanentRedirect } from 'next/navigation';

export default function LegacySettingsPage() {
  permanentRedirect('/staff/settings');
}
