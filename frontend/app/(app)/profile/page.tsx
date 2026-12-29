import type { Metadata } from "next";
import { Profile } from "@/components/profile";

export const metadata: Metadata = { title: "Your profile" };

// The page waits until AppShell has confirmed who is signed in.
export const instant = false;

export default function Page() {
  return <Profile />;
}
