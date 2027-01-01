"use client";

import Link from "next/link";
import { useState } from "react";
import useSWR from "swr";
import type { Activity, Page } from "@/lib/types";
import { ErrorMessage, Loading, PageTitle, Pager } from "./ui";

const VERBS: Record<Activity["action"], string> = {
  tool_created: "added the tool",
  tool_updated: "edited the tool",
  tool_deleted: "deleted the tool",
  tool_approved: "approved the tool",
  tool_rejected: "rejected the tool",
  category_created: "added the category",
  category_renamed: "renamed the category",
  category_deleted: "deleted the category",
  role_changed: "changed the role of",
  email_changed: "changed the email of",
  account_deleted: "deleted their account",
};

export function ActivityLog() {
  const [page, setPage] = useState(1);
  const { data, error } = useSWR<Page<Activity>, Error>(`/admin/activities?page=${page}`);

  return (
    <>
      <PageTitle>Activity</PageTitle>
      {error ? (
        <ErrorMessage>{error.message}</ErrorMessage>
      ) : !data ? (
        <Loading />
      ) : data.data.length === 0 ? (
        <p className="py-6">Nothing has happened yet.</p>
      ) : (
        <>
          <ol className="panel divide-y divide-line py-0">
            {data.data.map((activity) => (
              <Entry key={activity.id} activity={activity} />
            ))}
          </ol>
          <Pager page={data.meta.current_page} lastPage={data.meta.last_page} onChange={setPage} />
        </>
      )}
    </>
  );
}

function Entry({ activity: { action, subject, details, email, tool_id, user, created_at } }: { activity: Activity }) {
  // The person is gone, so the entry itself holds their name and role.
  const accountDeleted = action === "account_deleted";

  return (
    <li className="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1 py-3 text-sm">
      <p className="min-w-0 break-words">
        <span className="font-medium">{accountDeleted ? subject : (user?.name ?? "A former colleague")}</span>{" "}
        {VERBS[action]}{" "}
        {accountDeleted ? null : tool_id ? (
          <Link href={`/tools/${tool_id}`} className="text-accent-dark underline">
            {subject}
          </Link>
        ) : (
          <span className="font-medium">{subject}</span>
        )}
        {action === "email_changed" && ` from ${email}`}
        {details && (accountDeleted ? `(${details})` : ` to ${details}`)}
      </p>
      <time dateTime={created_at} className="text-muted">
        {new Date(created_at).toLocaleString("en-GB", { dateStyle: "medium", timeStyle: "short" })}
      </time>
    </li>
  );
}
