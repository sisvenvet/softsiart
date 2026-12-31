"use client";

import type { ReactNode, SubmitEvent } from "react";
import { useSubmit } from "@/lib/use-submit";
import type { TwoFactorMethod } from "@/lib/types";
import { ErrorMessage, Field } from "./ui";

const LABELS: Record<TwoFactorMethod, string> = {
  email: "Code from your email",
  app: "Code from Google Authenticator",
  telegram: "Code from Telegram",
};

/** Asks for a code. Other buttons, such as one to go back, can be passed as children. */
export function TwoFactorCodeForm({
  method,
  action,
  onVerify,
  children,
}: {
  method: TwoFactorMethod;
  action: string;
  onVerify: (code: string) => Promise<unknown>;
  children?: ReactNode;
}) {
  const { busy, submit, fieldError, message } = useSubmit();

  function handleSubmit(event: SubmitEvent<HTMLFormElement>) {
    event.preventDefault();
    // Apps show codes with a space in the middle.
    const code = String(new FormData(event.currentTarget).get("code")).replace(/\s/g, "");
    submit(() => onVerify(code));
  }

  return (
    <form onSubmit={handleSubmit} className="space-y-4">
      <ErrorMessage>{message}</ErrorMessage>
      <Field
        id="code"
        label={LABELS[method]}
        hint={method === "app" ? "6 digits. It changes every 30 seconds." : "6 digits. It works for 10 minutes."}
        error={fieldError("code")}
      >
        <input
          id="code"
          name="code"
          className="input"
          inputMode="numeric"
          autoComplete="one-time-code"
          autoFocus
          required
        />
      </Field>
      <div className="flex flex-wrap gap-3">
        <button className="btn btn-primary" disabled={busy}>
          {action}
        </button>
        {children}
      </div>
    </form>
  );
}
