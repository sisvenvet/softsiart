import type { Metadata } from "next";
import { CategoryManager } from "@/components/category-manager";
import { OwnerOnly } from "@/components/owner-only";

export const metadata: Metadata = { title: "Categories" };

// The page waits until AppShell has confirmed who is signed in.
export const instant = false;

export default function Page() {
  return (
    <OwnerOnly>
      <CategoryManager />
    </OwnerOnly>
  );
}
