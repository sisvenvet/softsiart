import type { Metadata } from "next";
import { ActivityLog } from "@/components/activity-log";

export const metadata: Metadata = { title: "Activity" };

// The page waits until AppShell has confirmed who is signed in.
export const instant = false;

export default function Page() {
  return <ActivityLog />;
}
