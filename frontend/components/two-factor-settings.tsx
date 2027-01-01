"use client";

import { useState, type SubmitEvent } from "react";
import useSWR, { useSWRConfig } from "swr";
import { api } from "@/lib/api";
import { TWO_FACTOR_METHODS, type Item, type TwoFactorMethod } from "@/lib/types";
import { useSubmit } from "@/lib/use-submit";
import { useUser } from "./app-shell";
import { useFeedback } from "./feedback";
import { PasswordInput } from "./password-input";
import { TwoFactorCodeForm } from "./two-factor";
import { ErrorMessage, Field, Loading } from "./ui";

/** What the person needs to finish setting a method up. */
type Setup =
  | { method: "email" }
  | { method: "app"; secret: string; qr_code: string }
  | { method: "telegram"; telegram_url: string; qr_code: string };

const DESCRIPTIONS: Record<TwoFactorMethod, string> = {
  email: "We send a code to your email address.",
  app: "An app on your phone shows the code, even without internet.",
  telegram: "Our bot sends you the code in Telegram.",
};

/** Lets people choose how they get their sign-in codes. */
export function TwoFactorSettings() {
  const { two_factor: current } = useUser();
  const { mutate } = useSWRConfig();
  const { toast } = useFeedback();
  const [setup, setSetup] = useState<Setup | null>(null);

  async function finish(code?: string) {
    await api("/user/two-factor", { method: "PUT", body: { code } });
    await mutate("/user");
    if (setup) toast(`You now get sign-in codes with ${TWO_FACTOR_METHODS[setup.method]}.`);
    setSetup(null);
  }

  if (setup) return <FinishSetup setup={setup} onFinish={finish} onCancel={() => setSetup(null)} />;

  return (
    <>
      <p className="mb-4 text-sm">
        Signing in takes your password and a code. Your method:{" "}
        <strong className="font-semibold">{TWO_FACTOR_METHODS[current]}</strong>.
      </p>
      <ChooseMethod key={current} current={current} onBegin={setSetup} />
    </>
  );
}

function ChooseMethod({
  current,
  onBegin,
}: {
  current: TwoFactorMethod;
  onBegin: (setup: Setup) => void;
}) {
  const { data: methods, error } = useSWR<Item<TwoFactorMethod[]>, Error>("/user/two-factor");
  const { busy, submit, fieldError, message } = useSubmit();

  if (error) return <ErrorMessage>{error.message}</ErrorMessage>;
  if (!methods) return <Loading />;

  function handleSubmit(event: SubmitEvent<HTMLFormElement>) {
    event.preventDefault();
    const { method, password } = Object.fromEntries(new FormData(event.currentTarget));

    submit(async () => {
      const begun = await api<Item<Setup>>("/user/two-factor", { method: "POST", body: { method, password } });
      onBegin(begun.data);
    });
  }

  return (
    <form onSubmit={handleSubmit} className="space-y-4">
      <ErrorMessage>{message ?? fieldError("method")}</ErrorMessage>
      <fieldset>
        <legend className="mb-2 text-sm font-medium">How do you want to get your codes?</legend>
        <div className="space-y-2">
          {methods.data.map((method) => (
            <label
              key={method}
              className="flex cursor-pointer items-start gap-3 rounded-md border border-field px-3 py-2 text-sm has-checked:border-accent has-checked:bg-accent-soft"
            >
              <input
                type="radio"
                name="method"
                value={method}
                defaultChecked={method === current}
                className="mt-1 accent-accent"
                required
              />
              <span>
                <span className="block font-medium">{TWO_FACTOR_METHODS[method]}</span>
                <span className="text-muted">{DESCRIPTIONS[method]}</span>
              </span>
            </label>
          ))}
        </div>
      </fieldset>
      <Field id="two_factor_password" label="Your password" error={fieldError("password")}>
        <PasswordInput id="two_factor_password" name="password" autoComplete="current-password" required />
      </Field>
      <button className="btn btn-primary" disabled={busy}>
        Continue
      </button>
    </form>
  );
}

function FinishSetup({
  setup,
  onFinish,
  onCancel,
}: {
  setup: Setup;
  onFinish: (code?: string) => Promise<void>;
  onCancel: () => void;
}) {
  const { busy, submit, fieldError, message } = useSubmit();
  const cancel = (
    <button type="button" className="btn" onClick={onCancel}>
      Cancel
    </button>
  );

  if (setup.method === "telegram") {
    const startMessage = `/start ${new URL(setup.telegram_url).searchParams.get("start")}`;

    return (
      <div className="space-y-4">
        <ol className="list-decimal space-y-2 pl-5 text-sm">
          <li>
            <a href={setup.telegram_url} target="_blank" rel="noopener noreferrer" className="text-accent underline">
              Open our bot in Telegram
            </a>
            , or scan this with your phone:
            {/* eslint-disable-next-line @next/next/no-img-element */}
            <img src={setup.qr_code} alt="QR code that opens our bot" width={192} height={192} className="mt-2" />
          </li>
          <li>
            Press Start there. In Telegram Web, send the bot this message instead:{" "}
            <code className="font-mono break-all">{startMessage}</code>
          </li>
          <li>Come back and press the button below.</li>
        </ol>
        <ErrorMessage>{message ?? fieldError("code")}</ErrorMessage>
        <div className="flex flex-wrap gap-3">
          <button type="button" className="btn btn-primary" disabled={busy} onClick={() => submit(() => onFinish())}>
            I pressed Start
          </button>
          {cancel}
        </div>
      </div>
    );
  }

  return (
    <div className="space-y-4">
      {setup.method === "app" && (
        <div className="space-y-3 text-sm">
          <p>Scan this with Google Authenticator or a similar app. Then enter the code it shows.</p>
          {/* eslint-disable-next-line @next/next/no-img-element */}
          <img src={setup.qr_code} alt="QR code for your authenticator app" width={192} height={192} />
          <p>
            Can&apos;t scan it? Enter this key in the app:{" "}
            <code className="font-mono break-all">{setup.secret}</code>
          </p>
        </div>
      )}
      {setup.method === "email" && <p className="text-sm">We sent you a code. Enter it to finish.</p>}
      <TwoFactorCodeForm method={setup.method} action="Confirm" onVerify={onFinish}>
        {cancel}
      </TwoFactorCodeForm>
    </div>
  );
}
