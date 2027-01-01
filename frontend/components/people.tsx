"use client";

import { useState, type SubmitEvent } from "react";
import useSWR, { useSWRConfig } from "swr";
import { api } from "@/lib/api";
import { ROLES, type Activity, type Page, type Role, type User } from "@/lib/types";
import { useSubmit } from "@/lib/use-submit";
import { useMember } from "./app-shell";
import { Dialog, useFeedback } from "./feedback";
import { PasswordInput } from "./password-input";
import { ErrorMessage, Field, Loading, PageTitle, Pager } from "./ui";

export function People() {
  const [page, setPage] = useState(1);
  const { data, error, mutate } = useSWR<Page<User>, Error>(`/users?page=${page}`);

  return (
    <>
      <PageTitle>People</PageTitle>
      <p className="mb-6 max-w-2xl text-muted">
        New accounts can&apos;t see anything until you give them a role. Choose &quot;No access&quot; to
        remove someone&apos;s access.
      </p>
      {error ? (
        <ErrorMessage>{error.message}</ErrorMessage>
      ) : !data ? (
        <Loading />
      ) : (
        <>
          <ul className="panel divide-y divide-line py-0">
            {data.data.map((user) => (
              <PersonRow key={user.id} user={user} onChanged={() => mutate()} />
            ))}
          </ul>
          <Pager page={data.meta.current_page} lastPage={data.meta.last_page} onChange={setPage} />
        </>
      )}
      <DeletedAccounts />
    </>
  );
}

function EmailDialog({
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

/** People who deleted their own account. Only their name, email and last role are kept. */
function DeletedAccounts() {
  const [page, setPage] = useState(1);
  const { data, error } = useSWR<Page<Activity>, Error>(`/admin/activities?action=account_deleted&page=${page}`);

  return (
    <section className="mt-10">
      <h2 className="mb-4 text-lg font-semibold">Deleted accounts{data && ` (${data.meta.total})`}</h2>
      {error ? (
        <ErrorMessage>{error.message}</ErrorMessage>
      ) : !data ? (
        <Loading />
      ) : data.data.length === 0 ? (
        <p className="text-sm text-muted">Nobody has deleted their account.</p>
      ) : (
        <>
          <ul className="panel divide-y divide-line py-0">
            {data.data.map(({ id, subject, details, email, created_at }) => (
              <li key={id} className="flex flex-wrap items-center justify-between gap-3 py-4">
                <div className="min-w-0">
                  <p className="font-medium break-words">{subject}</p>
                  {email && <p className="text-sm break-all text-muted">{email}</p>}
                  <p className="text-sm text-muted">
                    {details}, deleted on {new Date(created_at).toLocaleDateString("en-GB", { dateStyle: "long" })}
                  </p>
                </div>
                <span className="chip chip-danger">Deleted</span>
              </li>
            ))}
          </ul>
          <Pager page={data.meta.current_page} lastPage={data.meta.last_page} onChange={setPage} />
        </>
      )}
    </section>
  );
}

function PersonRow({ user, onChanged }: { user: User; onChanged: () => Promise<unknown> }) {
  const isSelf = useMember().id === user.id;
  const { busy, submit, fieldError, message } = useSubmit();
  const { toast } = useFeedback();
  const [editingEmail, setEditingEmail] = useState(false);

  function assign(role: string) {
    submit(async () => {
      await api(`/users/${user.id}/role`, { method: "PUT", body: { role: role || null } });
      await onChanged();
      toast(role ? `${user.name} is now ${ROLES[role as Role]}.` : `${user.name} no longer has access.`);
    });
  }

  return (
    <li className="flex flex-wrap items-center justify-between gap-3 py-4">
      <div className="min-w-0">
        <p className="font-medium break-words">{user.name}</p>
        <p className="text-sm break-all text-muted">{user.email}</p>
        <button
          type="button"
          className="cursor-pointer text-sm text-accent underline"
          aria-label={`Change email of ${user.name}`}
          onClick={() => setEditingEmail(true)}
        >
          Change email
        </button>
        {editingEmail && <EmailDialog user={user} onChanged={onChanged} onClose={() => setEditingEmail(false)} />}
        <ErrorMessage>{message ?? fieldError("role")}</ErrorMessage>
      </div>
      <div className="w-full sm:w-48">
        <select
          aria-label={`Role of ${user.name}`}
          className="input disabled:opacity-60"
          value={user.role ?? ""}
          disabled={busy || isSelf}
          onChange={(event) => assign(event.target.value)}
        >
          <option value="">No access</option>
          {Object.entries(ROLES).map(([value, label]) => (
            <option key={value} value={value}>
              {label}
            </option>
          ))}
        </select>
        {isSelf && <p className="mt-1 text-sm text-muted">You can&apos;t change your own role.</p>}
      </div>
    </li>
  );
}
