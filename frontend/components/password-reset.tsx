"use client";

import Link from "next/link";
import { useParams, useSearchParams } from "next/navigation";
import { useState, type SubmitEvent } from "react";
import { api } from "@/lib/api";
import { useSubmit } from "@/lib/use-submit";
import { AuthPage } from "./auth-page";
import { NewPasswordFields } from "./password-fields";
import { ErrorMessage, Field } from "./ui";

export function ForgotPassword() {
  const [sent, setSent] = useState(false);
  const { busy, submit, fieldError, message } = useSubmit();

  function handleSubmit(event: SubmitEvent<HTMLFormElement>) {
    event.preventDefault();
    const body = Object.fromEntries(new FormData(event.currentTarget));

    submit(async () => {
      await api("/password-reset-link", { method: "POST", body });
      setSent(true);
    });
  }

  return (
    <AuthPage title="Reset your password">
      {sent ? (
        <p role="status">
          If that email has an account, a link to set a new password is on its way. It works for one
          hour.
        </p>
      ) : (
        <form method="post" onSubmit={handleSubmit} className="space-y-4">
          <ErrorMessage>{message}</ErrorMessage>
          <Field
            id="email"
            label="Email"
            hint="We'll send you a link to set a new password."
            error={fieldError("email")}
          >
            <input id="email" name="email" type="email" className="input" autoComplete="email" required />
          </Field>
          <button className="btn btn-primary w-full" disabled={busy}>
            Send link
          </button>
        </form>
      )}
      <p className="mt-6 text-sm">
        <Link href="/login" className="text-accent underline">
          Back to sign in
        </Link>
      </p>
    </AuthPage>
  );
}

export function ResetPassword() {
  const { token } = useParams<{ token: string }>();
  const email = useSearchParams().get("email") ?? "";
  const [done, setDone] = useState(false);
  const { busy, submit, fieldError, message } = useSubmit();
  const linkError = fieldError("token") ?? fieldError("email");

  function handleSubmit(event: SubmitEvent<HTMLFormElement>) {
    event.preventDefault();
    const body = { ...Object.fromEntries(new FormData(event.currentTarget)), token, email };

    submit(async () => {
      await api("/password-reset", { method: "POST", body });
      setDone(true);
    });
  }

  if (done) {
    return (
      <AuthPage title="Password changed">
        <p role="status" className="mb-6">
          You can now sign in with your new password.
        </p>
        <Link href="/login" className="btn btn-primary">
          Sign in
        </Link>
      </AuthPage>
    );
  }

  return (
    <AuthPage title="Set a new password">
      <form method="post" onSubmit={handleSubmit} className="space-y-4">
        <ErrorMessage>{message}</ErrorMessage>
        {linkError && (
          <ErrorMessage>
            {linkError}{" "}
            <Link href="/forgot-password" className="underline">
              Get a new link
            </Link>
          </ErrorMessage>
        )}
        <NewPasswordFields label="New password" error={fieldError("password")} />
        <button className="btn btn-primary w-full" disabled={busy}>
          Change password
        </button>
      </form>
    </AuthPage>
  );
}
