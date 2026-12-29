import type { Metadata } from "next";
import { People } from "@/components/people";
import { OwnerOnly } from "@/components/owner-only";

export const metadata: Metadata = { title: "People" };

// The page waits until AppShell has confirmed who is signed in.
export const instant = false;

export default function Page() {
  return (
    <OwnerOnly>
      <People />
    </OwnerOnly>
  );
}
