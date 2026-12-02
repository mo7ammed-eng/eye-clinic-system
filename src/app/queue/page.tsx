import { permanentRedirect } from 'next/navigation';

export default function LegacyQueuePage() {
  permanentRedirect('/staff/queue');
}
