"use client";

import Link from "next/link";
import { useRouter } from "next/navigation";
import { useState, type SubmitEvent } from "react";
import { api } from "@/lib/api";
import type { TwoFactorMethod } from "@/lib/types";
import { useSubmit } from "@/lib/use-submit";
import { AuthPage } from "./auth-page";
import { NewPasswordFields } from "./password-fields";
import { PasswordInput } from "./password-input";
import { TwoFactorChallenge, type Challenge } from "./two-factor-challenge";
import { ErrorMessage, Field } from "./ui";

function openApp() {
  // A full page load makes sure nothing typed here stays in memory.
  // eslint-disable-next-line @next/next/no-location-assign-relative-destination
  window.location.assign("/");
}

export function AuthForm({ mode }: { mode: "login" | "register" }) {
  const { busy, submit, fieldError, message } = useSubmit();
  const router = useRouter();
  const registering = mode === "register";
  const [codeMethod, setCodeMethod] = useState<TwoFactorMethod | null>(null);

  function handleSubmit(event: SubmitEvent<HTMLFormElement>) {
    event.preventDefault();
    const body = Object.fromEntries(new FormData(event.currentTarget));

    submit(async () => {
      const result = await api<Challenge>(registering ? "/registration" : "/session", {
        method: "POST",
        body,
      });
      setCodeMethod(result.two_factor);
    });
  }

  if (codeMethod) {
    return (
      <TwoFactorChallenge
        initialMethod={codeMethod}
        onSignedIn={openApp}
        // The account already exists by now, so registering again would fail.
        onBack={() => (registering ? router.push("/login") : setCodeMethod(null))}
      />
    );
  }

  return (
    <AuthPage title={registering ? "Create an account" : "Sign in"} showSignIn={registering}>
      <form method="post" onSubmit={handleSubmit} className="space-y-4">
        <ErrorMessage>{message}</ErrorMessage>
        {registering && (
          <Field id="name" label="Name" error={fieldError("name")}>
            <input id="name" name="name" className="input" autoComplete="name" required />
          </Field>
        )}
        <Field id="email" label="Email" error={fieldError("email")}>
          <input id="email" name="email" type="email" className="input" autoComplete="email" required />
        </Field>
        {registering ? (
          <NewPasswordFields label="Password" error={fieldError("password")} />
        ) : (
          <Field id="password" label="Password" error={fieldError("password")}>
            <PasswordInput
              id="password"
              name="password"
              autoComplete="current-password"
              required
            />
          </Field>
        )}
        <button className="btn btn-primary w-full" disabled={busy}>
          {registering ? "Create account" : "Sign in"}
        </button>
      </form>
      {!registering && (
        <p className="mt-6 text-sm">
          <Link href="/forgot-password" className="text-accent underline">
            Forgot your password?
          </Link>
        </p>
      )}
      <p className={`${registering ? "mt-6" : "mt-3"} text-sm text-muted`}>
        {registering ? "Already have an account? " : "New here? "}
        <Link href={registering ? "/login" : "/register"} className="text-accent underline">
          {registering ? "Sign in" : "Create an account"}
        </Link>
      </p>
    </AuthPage>
  );
}
