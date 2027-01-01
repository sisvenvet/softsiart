"use client";

import type { SubmitEvent } from "react";
import { useSWRConfig } from "swr";
import { api } from "@/lib/api";
import type { User } from "@/lib/types";
import { useSubmit } from "@/lib/use-submit";
import { Dialog, useFeedback } from "./feedback";
import { PasswordInput } from "./password-input";
import { ErrorMessage, Field } from "./ui";

/** Lets an owner change the address someone signs in with. */
export function EmailDialog({
  user,
  onChanged,
  onClose,
}: {
  user: User;
  onChanged: () => Promise<unknown>;
  onClose: () => void;
}) {
  const { mutate } = useSWRConfig();
  const { busy, submit, fieldError, message } = useSubmit();
  const { toast } = useFeedback();

  function handleSubmit(event: SubmitEvent<HTMLFormElement>) {
    event.preventDefault();
    const body = Object.fromEntries(new FormData(event.currentTarget));

    submit(async () => {
      await api(`/users/${user.id}/email`, { method: "PUT", body });
      // Owners can change their own address here too.
      await Promise.all([onChanged(), mutate("/user")]);
      onClose();
      toast(`Email of ${user.name} changed.`);
    });
  }

  return (
    <Dialog title={`Change email of ${user.name}`} onClose={onClose}>
      <form onSubmit={handleSubmit} className="space-y-4">
        <ErrorMessage>{message}</ErrorMessage>
        <p className="text-sm">
          {user.name} signs in with this address, and gets codes and password links there. Check it carefully and
          tell them about the change.
        </p>
        <Field id="new_email" label="New email" error={fieldError("email")}>
          <input
            id="new_email"
            name="email"
            type="email"
            className="input"
            autoComplete="off"
            defaultValue={user.email}
            maxLength={255}
            required
          />
        </Field>
        <Field id="owner_password" label="Your own password" error={fieldError("password")}>
          <PasswordInput id="owner_password" name="password" autoComplete="current-password" required />
        </Field>
        <div className="flex flex-wrap justify-end gap-3">
          <button type="button" className="btn" onClick={onClose}>
            Cancel
          </button>
          <button className="btn btn-primary" disabled={busy}>
            Change email
          </button>
        </div>
      </form>
    </Dialog>
  );
}
