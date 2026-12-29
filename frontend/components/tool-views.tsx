"use client";

import Link from "next/link";
import { useParams, useRouter } from "next/navigation";
import useSWR, { useSWRConfig } from "swr";
import { api, ApiError } from "@/lib/api";
import { isToolListKey } from "@/lib/keys";
import { ROLES, TOOL_TYPES, type Item, type Tool } from "@/lib/types";
import { useSubmit } from "@/lib/use-submit";
import { Recommendations } from "./recommendations";
import { recommendationSummary } from "./tool-card";
import { ToolForm } from "./tool-form";
import { ErrorMessage, Loading, PageTitle } from "./ui";

function useTool() {
  const { id } = useParams<{ id: string }>();
  const { data, error } = useSWR<Item<Tool>, Error>(`/tools/${encodeURIComponent(id)}`);
  const notFound = error instanceof ApiError && error.status === 404;

  return {
    tool: error ? undefined : data?.data,
    fallback: notFound ? (
      <p>
        This tool doesn&apos;t exist or was deleted.{" "}
        <Link href="/tools" className="text-accent underline">
          See all tools
        </Link>
      </p>
    ) : error ? (
      <ErrorMessage>{error.message}</ErrorMessage>
    ) : (
      <Loading />
    ),
  };
}

export function EditTool() {
  const { tool, fallback } = useTool();

  if (!tool) return fallback;
  if (!tool.can.update) return <p>Only the person who shared this tool, or an owner, can edit it.</p>;

  return (
    <>
      <PageTitle>Edit {tool.name}</PageTitle>
      <ToolForm key={tool.id} tool={tool} />
    </>
  );
}

export function ToolDetails() {
  const { tool, fallback } = useTool();

  if (!tool) return fallback;

  return (
    <>
      <PageTitle
        action={
          <div className="flex flex-wrap gap-3">
            {tool.can.update && (
              <Link href={`/tools/${tool.id}/edit`} className="btn">
                Edit
              </Link>
            )}
            {tool.can.delete && <DeleteButton tool={tool} />}
            <a href={tool.url} target="_blank" rel="noopener noreferrer" className="btn btn-primary">
              Open tool
            </a>
          </div>
        }
      >
        {tool.name}
      </PageTitle>
      <div className="grid items-start gap-8 lg:grid-cols-[3fr_2fr]">
        <div className="min-w-0 space-y-6">
          <p className="text-sm text-muted">
            {TOOL_TYPES[tool.type]} shared by {tool.creator?.name ?? "a former colleague"}
            {tool.creator?.role && ` (${ROLES[tool.creator.role]})`} on{" "}
            {new Date(tool.created_at).toLocaleDateString("en-GB", { dateStyle: "long" })}
          </p>
          <p className="break-words whitespace-pre-line">{tool.description}</p>
          {tool.how_to_use && (
            <section>
              <h2 className="mb-2 text-lg font-semibold">How to use it</h2>
              <p className="panel break-words whitespace-pre-line">{tool.how_to_use}</p>
            </section>
          )}
          {tool.categories.length > 0 && (
            <section>
              <h2 className="mb-2 text-lg font-semibold">Categories</h2>
              <ul className="flex flex-wrap gap-x-4 gap-y-2 text-sm">
                {tool.categories.map(({ id, name, slug }) => (
                  <li key={id}>
                    <Link href={`/tools?category=${slug}`} className="text-accent underline">
                      {name}
                    </Link>
                  </li>
                ))}
              </ul>
            </section>
          )}
        </div>
        <section className="min-w-0">
          <h2 className="text-lg font-semibold">Recommendations</h2>
          <p className="mb-4 text-sm text-muted">{recommendationSummary(tool)}</p>
          <Recommendations tool={tool} />
        </section>
      </div>
    </>
  );
}

function DeleteButton({ tool }: { tool: Tool }) {
  const router = useRouter();
  const { mutate } = useSWRConfig();
  const { busy, submit, message } = useSubmit();

  function remove() {
    if (!window.confirm(`Delete ${tool.name}? Its recommendations are deleted too.`)) return;
    submit(async () => {
      await api(`/tools/${tool.id}`, { method: "DELETE" });
      await mutate(isToolListKey);
      router.push("/tools");
    });
  }

  return (
    <>
      <button className="btn btn-danger" disabled={busy} onClick={remove}>
        Delete
      </button>
      <ErrorMessage>{message}</ErrorMessage>
    </>
  );
}
