import type { Metadata } from "next";
import { ToolDetails } from "@/components/tool-views";

export const metadata: Metadata = { title: "Tool" };

// The page waits until AppShell has confirmed who is signed in.
export const instant = false;

export default function Page() {
  return <ToolDetails />;
}
