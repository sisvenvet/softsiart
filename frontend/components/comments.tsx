"use client";

import { useState, type SubmitEvent } from "react";
import useSWR, { useSWRConfig } from "swr";
import { api } from "@/lib/api";
import { isCommentKey } from "@/lib/keys";
import { ROLES, type Comment, type Page, type Tool } from "@/lib/types";
import { useSubmit } from "@/lib/use-submit";
import { useFeedback } from "./feedback";
import { ErrorMessage, Field, Loading, Pager } from "./ui";

export function Comments({ tool }: { tool: Tool }) {
  const [page, setPage] = useState(1);
  const { data, error } = useSWR<Page<Comment>, Error>(`/tools/${tool.id}/comments?page=${page}`);

  // Deleting the last comment on a page leaves that page empty.
  if (data && page > data.meta.last_page) setPage(data.meta.last_page);

  return (
    <section>
      <h2 className="mb-2 text-lg font-semibold">Comments{data && ` (${data.meta.total})`}</h2>
      <CommentForm tool={tool} onPosted={() => setPage(1)} />
      {error ? (
        <ErrorMessage>{error.message}</ErrorMessage>
      ) : !data ? (
        <Loading />
      ) : data.data.length === 0 ? (
        <p className="mt-4 text-sm text-muted">No comments yet.</p>
      ) : (
        <ul className="mt-6 space-y-5">
          {data.data.map((comment) => (
            <CommentItem key={comment.id} tool={tool} comment={comment} />
          ))}
        </ul>
      )}
      {data && (
        <Pager page={data.meta.current_page} lastPage={data.meta.last_page} onChange={setPage} />
      )}
    </section>
  );
}

function CommentForm({ tool, onPosted }: { tool: Tool; onPosted: () => void }) {
  const { mutate } = useSWRConfig();
  const { busy, submit, fieldError, message } = useSubmit();
  const { toast } = useFeedback();

  function handleSubmit(event: SubmitEvent<HTMLFormElement>) {
    event.preventDefault();
    const form = event.currentTarget;
    const body = { body: new FormData(form).get("body") };

    submit(async () => {
      await api(`/tools/${tool.id}/comments`, { method: "POST", body });
      form.reset();
      onPosted();
      await mutate(isCommentKey(tool.id));
      toast("Comment added.");
    });
  }

  return (
    <form onSubmit={handleSubmit} className="panel space-y-4">
      <ErrorMessage>{message}</ErrorMessage>
      <Field id="comment" label="Add a comment" error={fieldError("body")}>
        <textarea id="comment" name="body" rows={3} className="input" maxLength={2000} required />
      </Field>
      <button className="btn btn-primary" disabled={busy}>
        Comment
      </button>
    </form>
  );
}

function CommentItem({ tool, comment }: { tool: Tool; comment: Comment }) {
  const { mutate } = useSWRConfig();
  const { busy, submit, message } = useSubmit();
  const { toast, confirm } = useFeedback();
  const { id, user, body, can, created_at } = comment;

  async function remove() {
    const sure = await confirm({
      title: "Delete this comment?",
      text: "This can't be undone.",
      action: "Delete comment",
    });
    if (!sure) return;
    submit(async () => {
      await api(`/tools/${tool.id}/comments/${id}`, { method: "DELETE" });
      await mutate(isCommentKey(tool.id));
      toast("Comment deleted.");
    });
  }

  return (
    <li className="border-t border-line pt-4 text-sm">
      <div className="flex items-start justify-between gap-3">
        <div className="min-w-0">
          <p className="break-words">
            <span className="font-medium">{user?.name}</span>
            {user?.role && <span className="text-muted">, {ROLES[user.role]}</span>}
          </p>
          <p className="text-muted">
            {new Date(created_at).toLocaleDateString("en-GB", { dateStyle: "long" })}
          </p>
        </div>
        {can.delete && (
          <button
            type="button"
            className="btn btn-danger"
            aria-label={`Delete comment by ${user?.name}`}
            disabled={busy}
            onClick={remove}
          >
            Delete
          </button>
        )}
      </div>
      <p className="mt-2 break-words whitespace-pre-line">{body}</p>
      <ErrorMessage>{message}</ErrorMessage>
    </li>
  );
}
