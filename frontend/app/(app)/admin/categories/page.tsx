import type { Metadata } from "next";
import { CategoryManager } from "@/components/category-manager";

export const metadata: Metadata = { title: "Categories" };

// The page waits until AppShell has confirmed who is signed in.
export const instant = false;

export default function Page() {
  return <CategoryManager />;
}
