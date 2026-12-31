import { AdminNav } from "@/components/admin-nav";
import { OwnerOnly } from "@/components/owner-only";

export default function AdminLayout({ children }: LayoutProps<"/admin">) {
  return (
    <OwnerOnly>
      <AdminNav />
      {children}
    </OwnerOnly>
  );
}
