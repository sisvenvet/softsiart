"use client";

import Link from "next/link";
import type { SubmitEvent } from "react";
import { api } from "@/lib/api";
import { useSubmit } from "@/lib/use-submit";
import { ErrorMessage, Field } from "./ui";

export function AuthForm({ mode }: { mode: "login" | "register" }) {
  const { busy, submit, fieldError, message } = useSubmit();
  const registering = mode === "register";

  function handleSubmit(event: SubmitEvent<HTMLFormElement>) {
    event.preventDefault();
    const body = Object.fromEntries(new FormData(event.currentTarget));

    submit(async () => {
      await api(registering ? "/registration" : "/session", { method: "POST", body });
      // A full page load makes sure nothing typed here stays in memory.
      // eslint-disable-next-line @next/next/no-location-assign-relative-destination
      window.location.assign("/");
    });
  }

  return (
    <main className="mx-auto w-full max-w-sm px-4 py-16">
      <p className="mb-8 font-semibold">AI toolbox</p>
      <h1 className="mb-6 text-2xl font-semibold tracking-tight">
        {registering ? "Create an account" : "Sign in"}
      </h1>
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
        <Field
          id="password"
          label="Password"
          hint={registering ? "At least 8 characters." : undefined}
          error={fieldError("password")}
        >
          <input
            id="password"
            name="password"
            type="password"
            className="input"
            autoComplete={registering ? "new-password" : "current-password"}
            required
          />
        </Field>
        {registering && (
          <Field id="password_confirmation" label="Repeat password">
            <input
              id="password_confirmation"
              name="password_confirmation"
              type="password"
              className="input"
              autoComplete="new-password"
              required
            />
          </Field>
        )}
        <button className="btn btn-primary w-full" disabled={busy}>
          {registering ? "Create account" : "Sign in"}
        </button>
      </form>
      <p className="mt-6 text-sm text-muted">
        {registering ? "Already have an account? " : "New here? "}
        <Link href={registering ? "/login" : "/register"} className="text-accent underline">
          {registering ? "Sign in" : "Create an account"}
        </Link>
      </p>
    </main>
  );
}
