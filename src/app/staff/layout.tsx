import StaffGuard from '@/components/guards/StaffGuard';

export default function StaffLayout({ children }: { children: React.ReactNode }) {
  return <StaffGuard>{children}</StaffGuard>;
}
