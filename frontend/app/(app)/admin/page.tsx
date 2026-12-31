import type { Metadata } from "next";
import { AdminTools } from "@/components/admin-tools";

export const metadata: Metadata = { title: "Admin" };

// The page waits until AppShell has confirmed who is signed in.
export const instant = false;

export default function Page() {
  return <AdminTools />;
}
