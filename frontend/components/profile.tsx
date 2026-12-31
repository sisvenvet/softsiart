"use client";

import type { ReactNode, SubmitEvent } from "react";
import { useSWRConfig } from "swr";
import { api } from "@/lib/api";
import { isToolKey } from "@/lib/keys";
import { ROLES } from "@/lib/types";
import { useSubmit } from "@/lib/use-submit";
import { useUser } from "./app-shell";
import { useFeedback } from "./feedback";
import { NewPasswordFields } from "./password-fields";
import { PasswordInput } from "./password-input";
import { TwoFactorSettings } from "./two-factor-settings";
import { Avatar, ErrorMessage, Field, PageTitle } from "./ui";

export function Profile() {
  const { name, email, role } = useUser();

  return (
    <>
      <PageTitle>Your profile</PageTitle>
      <div className="grid items-start gap-6 lg:grid-cols-2">
        <section aria-label="Summary" className="panel flex items-center gap-4 lg:col-span-2">
          <Avatar name={name} large />
          <div className="min-w-0">
            <p className="text-lg font-semibold break-words">{name}</p>
            <p className="text-sm break-all text-muted">{email}</p>
            <p className="chip mt-2 w-fit">{role ? ROLES[role] : "Waiting for a role"}</p>
          </div>
        </section>
        <DetailsForm />
        <PasswordForm />
        <TwoFactorSection />
        <DeleteAccountForm />
      </div>
    </>
  );
}

function Section({
  title,
  className = "",
  children,
}: {
  title: string;
  className?: string;
  children: ReactNode;
}) {
  return (
    <section className={`panel ${className}`}>
      <h2 className="mb-4 text-lg font-semibold">{title}</h2>
      {children}
    </section>
  );
}

function DetailsForm() {
  const user = useUser();
  const { mutate } = useSWRConfig();
  const { busy, submit, fieldError, message } = useSubmit();
  const { toast } = useFeedback();

  function handleSubmit(event: SubmitEvent<HTMLFormElement>) {
    event.preventDefault();
    const body = Object.fromEntries(new FormData(event.currentTarget));

    submit(async () => {
      await api("/user", { method: "PATCH", body });
      // Tools show the name of the person who shared them, so they need refreshing too.
      await mutate((key) => key === "/user" || isToolKey(key));
      toast("Profile saved.");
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
        <button className="btn btn-primary" disabled={busy}>
          Save changes
        </button>
      </form>
    </Section>
  );
}

function PasswordForm() {
  const { busy, submit, fieldError, message } = useSubmit();
  const { toast } = useFeedback();

  function handleSubmit(event: SubmitEvent<HTMLFormElement>) {
    event.preventDefault();
    const form = event.currentTarget;
    const body = Object.fromEntries(new FormData(form));

    submit(async () => {
      await api("/user/password", { method: "PUT", body });
      form.reset();
      toast("Password changed. Your other devices have been signed out.");
    });
  }

  return (
    <Section title="Password" className="lg:row-span-3">
      <form onSubmit={handleSubmit} className="space-y-4">
        <ErrorMessage>{message}</ErrorMessage>
        <Field id="current_password" label="Current password" error={fieldError("current_password")}>
          <PasswordInput
            id="current_password"
            name="current_password"
            autoComplete="current-password"
            required
          />
        </Field>
        <NewPasswordFields label="New password" error={fieldError("password")} />
        <button className="btn btn-primary" disabled={busy}>
          Change password
        </button>
      </form>
    </Section>
  );
}

function TwoFactorSection() {
  return (
    <Section title="Two-factor authentication">
      <TwoFactorSettings />
    </Section>
  );
}

function DeleteAccountForm() {
  const { busy, submit, fieldError, message } = useSubmit();
  const { confirm } = useFeedback();

  async function handleSubmit(event: SubmitEvent<HTMLFormElement>) {
    event.preventDefault();
    const body = Object.fromEntries(new FormData(event.currentTarget));
    const sure = await confirm({
      title: "Delete your account?",
      text: "This can't be undone.",
      action: "Delete account",
    });
    if (!sure) return;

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
          <PasswordInput
            id="delete_password"
            name="password"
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
