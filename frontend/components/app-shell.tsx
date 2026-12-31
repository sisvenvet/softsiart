"use client";

import Link from "next/link";
import { usePathname, useRouter } from "next/navigation";
import { createContext, useContext, useEffect, type ReactNode } from "react";
import useSWR, { SWRConfig, useSWRConfig } from "swr";
import { api, ApiError } from "@/lib/api";
import { ROLES, type Item, type Role, type User } from "@/lib/types";
import { useSubmit } from "@/lib/use-submit";
import { FeedbackProvider } from "./feedback";
import { Landing } from "./landing";
import { Footer, Logo, SiteLayout } from "./site-layout";
import { Avatar, ErrorMessage, Loading } from "./ui";

type Member = User & { role: Role };

const UserContext = createContext<User | null>(null);

export function useUser(): User {
  const user = useContext(UserContext);
  if (!user) throw new Error("useUser must be used inside AppShell");
  return user;
}

/** The signed-in user on pages that need a role, which is every page except the profile. */
export function useMember(): Member {
  const user = useUser();
  if (user.role === null) throw new Error("useMember must be used by someone with a role");
  return { ...user, role: user.role };
}

export function AppShell({ children }: { children: ReactNode }) {
  const { mutate } = useSWRConfig();

  return (
    <SWRConfig
      value={{
        fetcher: (path: string) => api(path),
        shouldRetryOnError: false,
        onError: (error, key) => {
          // The session ended while the app was open, so check who is signed in again.
          if (error instanceof ApiError && error.status === 401 && key !== "/user") mutate("/user");
        },
      }}
    >
      <FeedbackProvider>
        <Gate>{children}</Gate>
      </FeedbackProvider>
    </SWRConfig>
  );
}

function Gate({ children }: { children: ReactNode }) {
  const router = useRouter();
  const pathname = usePathname();
  const { data, error, mutate } = useSWR<Item<User>, Error>("/user");
  const signedOut = error instanceof ApiError && error.status === 401;

  const showLanding = signedOut && pathname === "/";

  useEffect(() => {
    if (signedOut && !showLanding) router.replace("/login");
  }, [signedOut, showLanding, router]);

  if (error && !signedOut) {
    return (
      <main className="mx-auto max-w-md space-y-4 px-4 py-16">
        <ErrorMessage>{error.message}</ErrorMessage>
        <button className="btn" onClick={() => mutate()}>
          Try again
        </button>
      </main>
    );
  }

  if (showLanding) return <Landing />;

  if (signedOut || !data) {
    return (
      <main className="mx-auto max-w-6xl px-4">
        <Loading />
      </main>
    );
  }

  const user = data.data;

  if (user.role === null && pathname !== "/profile") {
    return (
      <SiteLayout showSignIn={false} userId={user.id}>
        <main className="mx-auto w-full max-w-md space-y-4 px-4 py-16">
          <h1 className="text-2xl font-semibold tracking-tight">Waiting for access</h1>
          <p>
            Your account ({user.email}) is ready, but an owner still needs to give you a role before
            you can see the tools.
          </p>
          <div className="flex flex-wrap gap-3">
            <button className="btn btn-primary" onClick={() => mutate()}>
              Check again
            </button>
            <Link href="/profile" className="btn">
              Your profile
            </Link>
            <SignOutButton />
          </div>
        </main>
      </SiteLayout>
    );
  }

  return (
    <UserContext value={user}>
      <a
        href="#content"
        className="btn btn-primary sr-only focus:not-sr-only focus:absolute focus:top-3 focus:left-4 focus:z-50"
      >
        Skip to content
      </a>
      <Header user={user} />
      <main id="content" tabIndex={-1} className="mx-auto w-full max-w-6xl flex-1 px-4 py-6 outline-none sm:py-8">{children}</main>
      <Footer userId={user.id} />
    </UserContext>
  );
}

function Header({ user }: { user: User }) {
  const pathname = usePathname();
  const links = [
    // Without a role, both of these only say that access is pending.
    ...(user.role
      ? [
          { href: "/", label: "For you" },
          { href: "/tools", label: "All tools" },
        ]
      : []),
    ...(user.role === "owner"
      ? [
          { href: "/admin/users", label: "People" },
          { href: "/admin/categories", label: "Categories" },
        ]
      : []),
  ];

  return (
    <header className="border-b border-line bg-surface">
      <div className="mx-auto flex max-w-6xl flex-wrap items-center gap-x-6 gap-y-2 px-4 py-3">
        <Logo />
        <nav aria-label="Main" className="order-last flex w-full gap-1 overflow-x-auto md:order-none md:w-auto">
          {links.map(({ href, label }) => {
            const active = href === "/" ? pathname === "/" : pathname.startsWith(href);
            return (
              <Link
                key={href}
                href={href}
                aria-current={active ? "page" : undefined}
                className="flex min-h-10 items-center rounded-md px-3 text-sm whitespace-nowrap text-muted hover:text-ink aria-[current=page]:bg-accent-soft aria-[current=page]:font-medium aria-[current=page]:text-accent-dark"
              >
                {label}
              </Link>
            );
          })}
        </nav>
        <div className="ml-auto flex items-center gap-3 text-sm">
          <Link
            href="/profile"
            aria-current={pathname === "/profile" ? "page" : undefined}
            className="flex min-h-10 items-center gap-2 rounded-md px-1 hover:text-accent-dark aria-[current=page]:text-accent-dark"
          >
            <Avatar name={user.name} />
            <span className="sr-only sm:not-sr-only sm:max-w-56 sm:truncate">
              {user.name}
              {user.role && `, ${ROLES[user.role]}`}
            </span>
          </Link>
          <SignOutButton />
        </div>
      </div>
    </header>
  );
}

function SignOutButton() {
  const { busy, submit, message } = useSubmit();

  function signOut() {
    submit(async () => {
      await api("/session", { method: "DELETE" });
      // A full page load clears everything the previous user had loaded.
      // eslint-disable-next-line @next/next/no-location-assign-relative-destination
      window.location.assign("/login");
    });
  }

  return (
    <>
      <button className="btn" disabled={busy} onClick={signOut}>
        Sign out
      </button>
      {message && <ErrorMessage>{message}</ErrorMessage>}
    </>
  );
}
