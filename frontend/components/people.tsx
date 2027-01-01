"use client";

import { useState } from "react";
import useSWR from "swr";
import { api } from "@/lib/api";
import { ROLES, type Page, type Role, type User } from "@/lib/types";
import { useSubmit } from "@/lib/use-submit";
import { useMember } from "./app-shell";
import { DeletedAccounts } from "./deleted-accounts";
import { EmailDialog } from "./email-dialog";
import { useFeedback } from "./feedback";
import { ErrorMessage, Loading, PageTitle, Pager } from "./ui";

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
