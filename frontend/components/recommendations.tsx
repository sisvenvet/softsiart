"use client";

import { useState, type SubmitEvent } from "react";
import useSWR, { useSWRConfig } from "swr";
import { api } from "@/lib/api";
import { isToolKey } from "@/lib/keys";
import { ROLES, type Page, type Recommendation, type Role, type Tool } from "@/lib/types";
import { useSubmit } from "@/lib/use-submit";
import { useMember } from "./app-shell";
import { useFeedback } from "./feedback";
import { CheckboxGroup, ErrorMessage, Field, Loading, Pager } from "./ui";

const roleOptions = Object.entries(ROLES).map(([value, label]) => ({ value, label }));
const roleNames = (roles: Role[]) => roles.map((role) => ROLES[role]).join(", ");

export function Recommendations({ tool }: { tool: Tool }) {
  const [page, setPage] = useState(1);
  const { data, error } = useSWR<Page<Recommendation>, Error>(
    `/tools/${tool.id}/recommendations?page=${page}`,
  );
  const mine = tool.my_recommendation;

  return (
    <>
      <RecommendForm key={`${tool.id}-${mine?.id}-${mine?.updated_at}`} tool={tool} />
      {error ? (
        <ErrorMessage>{error.message}</ErrorMessage>
      ) : !data ? (
        <Loading />
      ) : (
        <ul className="mt-6 space-y-5">
          {data.data.map(({ id, user, roles, note }) => (
            <li key={id} className="border-t border-line pt-4 text-sm">
              <p>
                <span className="font-medium">{user?.name}</span>
                {user?.role && <span className="text-muted">, {ROLES[user.role]}</span>}
              </p>
              <p className="text-muted">Recommended for {roleNames(roles)}</p>
              {note && <p className="mt-2 break-words whitespace-pre-line">{note}</p>}
            </li>
          ))}
        </ul>
      )}
      {data && (
        <Pager page={data.meta.current_page} lastPage={data.meta.last_page} onChange={setPage} />
      )}
    </>
  );
}

function RecommendForm({ tool }: { tool: Tool }) {
  const { role } = useMember();
  const { mutate } = useSWRConfig();
  const { busy, submit, fieldError, message } = useSubmit();
  const { toast } = useFeedback();
  const mine = tool.my_recommendation;
  const path = `/tools/${tool.id}/recommendation`;

  function handleSubmit(event: SubmitEvent<HTMLFormElement>) {
    event.preventDefault();
    const data = new FormData(event.currentTarget);
    const body = { roles: data.getAll("roles"), note: data.get("note") };

    submit(async () => {
      await api(path, { method: "PUT", body });
      await mutate(isToolKey);
      toast(mine ? "Recommendation updated." : `You recommended ${tool.name}.`);
    });
  }

  function withdraw() {
    submit(async () => {
      await api(path, { method: "DELETE" });
      await mutate(isToolKey);
      toast("Recommendation withdrawn.");
    });
  }

  return (
    <form onSubmit={handleSubmit} className="panel space-y-4">
      <ErrorMessage>{message}</ErrorMessage>
      <CheckboxGroup
        legend={mine ? "You recommend this for" : "Recommend this for"}
        name="roles"
        options={roleOptions}
        selected={mine?.roles ?? [role]}
        error={fieldError("roles")}
      />
      <Field id="note" label="Why? (optional)" error={fieldError("note")}>
        <textarea
          id="note"
          name="note"
          rows={3}
          className="input"
          maxLength={1000}
          defaultValue={mine?.note ?? ""}
        />
      </Field>
      <div className="flex gap-3">
        <button className="btn btn-primary" disabled={busy}>
          {mine ? "Update" : "Recommend"}
        </button>
        {mine && (
          <button type="button" className="btn" disabled={busy} onClick={withdraw}>
            Withdraw
          </button>
        )}
      </div>
    </form>
  );
}
