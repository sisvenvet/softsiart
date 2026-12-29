"use client";

import { useState, type ReactNode, type SubmitEvent } from "react";
import { useSWRConfig } from "swr";
import { api } from "@/lib/api";
import { isToolKey } from "@/lib/keys";
import { useSubmit } from "@/lib/use-submit";
import { useUser } from "./app-shell";
import { NewPasswordFields } from "./password-fields";
import { ErrorMessage, Field, PageTitle } from "./ui";

export function Profile() {
  return (
    <>
      <PageTitle>Your profile</PageTitle>
      <div className="max-w-xl space-y-6">
        <DetailsForm />
        <PasswordForm />
        <DeleteAccountForm />
      </div>
    </>
  );
}

function Section({ title, children }: { title: string; children: ReactNode }) {
  return (
    <section className="panel">
      <h2 className="mb-4 text-lg font-semibold">{title}</h2>
      {children}
    </section>
  );
}

function SaveRow({ label, busy, saved }: { label: string; busy: boolean; saved: string | null }) {
  return (
    <div className="flex items-center gap-3">
      <button className="btn btn-primary shrink-0" disabled={busy}>
        {label}
      </button>
      <p role="status" className="text-sm text-accent-dark">
        {!busy && saved}
      </p>
    </div>
  );
}

function DetailsForm() {
  const user = useUser();
  const { mutate } = useSWRConfig();
  const { busy, submit, fieldError, message } = useSubmit();
  const [saved, setSaved] = useState<string | null>(null);

  function handleSubmit(event: SubmitEvent<HTMLFormElement>) {
    event.preventDefault();
    const body = Object.fromEntries(new FormData(event.currentTarget));

    setSaved(null);
    submit(async () => {
      await api("/user", { method: "PATCH", body });
      // Tools show the name of the person who shared them, so they need refreshing too.
      await mutate((key) => key === "/user" || isToolKey(key));
      setSaved("Saved.");
    });
  }

  return (
    <Section title="Name and email">
      <form onSubmit={handleSubmit} className="space-y-4">
        <ErrorMessage>{message}</ErrorMessage>
        <Field id="name" label="Name" error={fieldError("name")}>
          <input
            id="name"
            name="name"
            className="input"
            autoComplete="name"
            defaultValue={user.name}
            maxLength={255}
            required
          />
        </Field>
        <Field id="email" label="Email" error={fieldError("email")}>
          <input
            id="email"
            name="email"
            type="email"
            className="input"
            autoComplete="email"
            defaultValue={user.email}
            maxLength={255}
            required
          />
        </Field>
        <SaveRow label="Save changes" busy={busy} saved={saved} />
      </form>
    </Section>
  );
}

function PasswordForm() {
  const { busy, submit, fieldError, message } = useSubmit();
  const [saved, setSaved] = useState<string | null>(null);

  function handleSubmit(event: SubmitEvent<HTMLFormElement>) {
    event.preventDefault();
    const form = event.currentTarget;
    const body = Object.fromEntries(new FormData(form));

    setSaved(null);
    submit(async () => {
      await api("/user/password", { method: "PUT", body });
      form.reset();
      setSaved("Password changed. Your other devices have been signed out.");
    });
  }

  return (
    <Section title="Password">
      <form onSubmit={handleSubmit} className="space-y-4">
        <ErrorMessage>{message}</ErrorMessage>
        <Field id="current_password" label="Current password" error={fieldError("current_password")}>
          <input
            id="current_password"
            name="current_password"
            type="password"
            className="input"
            autoComplete="current-password"
            required
          />
        </Field>
        <NewPasswordFields label="New password" error={fieldError("password")} />
        <SaveRow label="Change password" busy={busy} saved={saved} />
      </form>
    </Section>
  );
}

function DeleteAccountForm() {
  const { busy, submit, fieldError, message } = useSubmit();

  function handleSubmit(event: SubmitEvent<HTMLFormElement>) {
    event.preventDefault();
    const body = Object.fromEntries(new FormData(event.currentTarget));
    if (!window.confirm("Delete your account? This can't be undone.")) return;

    submit(async () => {
      await api("/user", { method: "DELETE", body });
      // eslint-disable-next-line @next/next/no-location-assign-relative-destination
      window.location.assign("/login");
    });
  }

  return (
    <Section title="Delete account">
      <form onSubmit={handleSubmit} className="space-y-4">
        <p className="text-sm">
          This deletes your account and your recommendations. Tools you shared stay available to your
          colleagues.
        </p>
        <ErrorMessage>{message}</ErrorMessage>
        <Field id="delete_password" label="Enter your password to confirm" error={fieldError("password")}>
          <input
            id="delete_password"
            name="password"
            type="password"
            className="input"
            autoComplete="current-password"
            required
          />
        </Field>
        <button className="btn btn-danger" disabled={busy}>
          Delete account
        </button>
      </form>
    </Section>
  );
}
