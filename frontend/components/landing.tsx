import Link from "next/link";
import { SiteLayout } from "./site-layout";

/** What visitors see before they sign in. */
export function Landing() {
  return (
    <SiteLayout>
      <main className="mx-auto w-full max-w-6xl px-4 py-16 sm:py-24">
        <h1 className="max-w-2xl text-4xl font-semibold tracking-tight text-balance sm:text-5xl">
          The AI tools your teams already use
        </h1>
        <p className="mt-6 max-w-xl text-lg text-muted">
          Find tools, libraries and apps recommended by colleagues in your role, and share the ones
          that help you.
        </p>
        <p className="mt-6">
          New here?{" "}
          <Link href="/register" className="text-accent underline">
            Create an account
          </Link>
        </p>
      </main>
    </SiteLayout>
  );
}
