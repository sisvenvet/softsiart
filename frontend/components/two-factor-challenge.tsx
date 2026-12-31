"use client";

import { useState } from "react";
import { api } from "@/lib/api";
import type { TwoFactorMethod } from "@/lib/types";
import { useSubmit } from "@/lib/use-submit";
import { AuthPage } from "./auth-page";
import { TwoFactorCodeForm } from "./two-factor";
import { ErrorMessage } from "./ui";

export type Challenge = { two_factor: TwoFactorMethod };

const INSTRUCTIONS: Record<TwoFactorMethod, { title: string; text: string }> = {
  email: { title: "Check your email", text: "We sent you a code to finish signing in." },
  app: { title: "Enter your code", text: "Open Google Authenticator on your phone and enter the code for AI toolbox." },
  telegram: { title: "Check Telegram", text: "Our bot sent you a code to finish signing in." },
};

/** The second step of signing in, after the password. */
export function TwoFactorChallenge({
  initialMethod,
  onSignedIn,
  onBack,
}: {
  initialMethod: TwoFactorMethod;
  onSignedIn: () => void;
  onBack: () => void;
}) {
  const [method, setMethod] = useState(initialMethod);
  const { busy, submit, message } = useSubmit();
  const { title, text } = INSTRUCTIONS[method];

  function send(byEmail: boolean) {
    submit(async () => {
      const sent = await api<Challenge>("/two-factor-challenge", { method: "PUT", body: { email: byEmail } });
      setMethod(sent.two_factor);
    });
  }

  return (
    <AuthPage title={title}>
      <p className="mb-6">{text}</p>
      <div className="space-y-4">
        <ErrorMessage>{message}</ErrorMessage>
        <TwoFactorCodeForm
          key={method}
          method={method}
          action="Sign in"
          onVerify={async (code) => {
            await api("/two-factor-challenge", { method: "POST", body: { code } });
            onSignedIn();
          }}
        >
          {method !== "app" && (
            <button type="button" className="btn" disabled={busy} onClick={() => send(method === "email")}>
              Send a new code
            </button>
          )}
          <button type="button" className="btn" onClick={onBack}>
            Back
          </button>
        </TwoFactorCodeForm>
        {method !== "email" && (
          <button
            type="button"
            className="cursor-pointer text-sm text-accent underline"
            disabled={busy}
            onClick={() => send(true)}
          >
            Can&apos;t use your phone? Get a code by email
          </button>
        )}
      </div>
    </AuthPage>
  );
}
