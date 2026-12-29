import type { ReactNode } from "react";
import { SiteLayout } from "./site-layout";

export function AuthPage({
  title,
  showSignIn,
  children,
}: {
  title: string;
  showSignIn?: boolean;
  children: ReactNode;
}) {
  return (
    <SiteLayout showSignIn={showSignIn}>
      <main className="mx-auto w-full max-w-sm px-4 py-12">
        <h1 className="mb-6 text-2xl font-semibold tracking-tight">{title}</h1>
        {children}
      </main>
    </SiteLayout>
  );
}
