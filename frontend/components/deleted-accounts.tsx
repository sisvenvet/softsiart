"use client";

import { useState } from "react";
import useSWR from "swr";
import type { Activity, Page } from "@/lib/types";
import { ErrorMessage, Loading, Pager } from "./ui";

/** People who deleted their own account. Only their name, email and last role are kept. */
export function DeletedAccounts() {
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
