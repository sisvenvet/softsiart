"use client";

import Link from "next/link";
import { useSyncExternalStore, type ReactNode } from "react";

export function Logo() {
  return (
    <Link href="/" className="flex items-center gap-2 font-semibold">
      <svg viewBox="0 0 32 32" className="size-8" aria-hidden="true">
        <rect width="32" height="32" rx="7" className="fill-accent" />
        <path d="M12 11V9.5A1.5 1.5 0 0 1 13.5 8h5A1.5 1.5 0 0 1 20 9.5V11" fill="none" stroke="#fff" strokeWidth="2" />
        <rect x="6" y="11" width="20" height="13" rx="2" fill="#fff" />
        <path d="M6 17h7.5M18.5 17H26" className="stroke-accent" strokeWidth="2" />
        <rect x="13.5" y="15" width="5" height="4" rx="1" className="fill-accent" />
      </svg>
      AI toolbox
    </Link>
  );
}

/** The layout for pages that work without the app menu, such as the welcome and sign-in pages. */
export function SiteLayout({
  showSignIn = true,
  userId,
  children,
}: {
  showSignIn?: boolean;
  userId?: number;
  children: ReactNode;
}) {
  return (
    <>
      <header className="border-b border-line bg-surface">
        <div className="mx-auto flex min-h-16 max-w-6xl items-center justify-between px-4 py-3">
          <Logo />
          {showSignIn && (
            <Link href="/login" className="btn btn-primary">
              Sign in
            </Link>
          )}
        </div>
      </header>
      {children}
      <Footer userId={userId} />
    </>
  );
}

export function Footer({ userId }: { userId?: number }) {
  return (
    <footer className="mt-auto border-t border-line">
      <div className="mx-auto flex max-w-6xl flex-wrap justify-between gap-x-6 gap-y-2 px-4 py-4 text-sm text-muted">
        <Clock />
        {userId !== undefined && <p>User ID: {userId}</p>}
      </div>
    </footer>
  );
}

const MINUTE = 60_000;

function subscribeToClock(onChange: () => void) {
  const timer = setInterval(onChange, 1000);
  return () => clearInterval(timer);
}

function Clock() {
  // The server doesn't know the visitor's time zone, so the time appears once the page is running.
  const minute = useSyncExternalStore(
    subscribeToClock,
    () => Math.floor(Date.now() / MINUTE),
    () => null,
  );
  if (minute === null) return <p>&nbsp;</p>;

  const now = new Date(minute * MINUTE);
  return (
    <p>
      <time dateTime={now.toISOString()}>
        {now.toLocaleString("en-GB", { dateStyle: "long", timeStyle: "short" })}
      </time>
    </p>
  );
}
