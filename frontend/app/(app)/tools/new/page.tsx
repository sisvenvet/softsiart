import type { Metadata } from "next";
import { ToolForm } from "@/components/tool-form";
import { PageTitle } from "@/components/ui";

export const metadata: Metadata = { title: "Share a tool" };

// The page waits until AppShell has confirmed who is signed in.
export const instant = false;

export default function Page() {
  return (
    <>
      <PageTitle>Share a tool</PageTitle>
      <ToolForm />
    </>
  );
}
