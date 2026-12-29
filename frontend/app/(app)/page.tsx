import type { Metadata } from "next";
import { Dashboard } from "@/components/dashboard";

export const metadata: Metadata = { title: "For you" };

// The page waits until AppShell has confirmed who is signed in.
export const instant = false;

export default function Page() {
  return <Dashboard />;
}
