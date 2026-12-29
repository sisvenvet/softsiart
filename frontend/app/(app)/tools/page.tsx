import type { Metadata } from "next";
import { ToolList } from "@/components/tool-list";

export const metadata: Metadata = { title: "All tools" };

// The page waits until AppShell has confirmed who is signed in.
export const instant = false;

export default function Page() {
  return <ToolList />;
}
