"use client";

import Link from "next/link";
import { useParams, useRouter } from "next/navigation";
import useSWR, { useSWRConfig } from "swr";
import { api, ApiError } from "@/lib/api";
import { isToolListKey } from "@/lib/keys";
import { DIFFICULTIES, ROLES, TOOL_TYPES, type Item, type Tool } from "@/lib/types";
import { useSubmit } from "@/lib/use-submit";
import { useFeedback } from "./feedback";
import { Comments } from "./comments";
import { AverageRating, RateTool } from "./rating";
import { Recommendations } from "./recommendations";
import { recommendationSummary } from "./tool-card";
import { EditToolButton } from "./tool-dialog";
import { ToolForm } from "./tool-form";
import { ToolImages } from "./tool-images";
import { ReviewButtons, StatusChip } from "./tool-status";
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
            {tool.can.update && <EditToolButton tool={tool} />}
            {tool.can.delete && <DeleteButton tool={tool} />}
            <a href={tool.url} target="_blank" rel="noopener noreferrer" className="btn btn-primary">
              Open tool
            </a>
          </div>
        }
      >
        {tool.name}
      </PageTitle>
      {tool.status !== "approved" && (
        <div className="panel mb-6 flex flex-wrap items-center justify-between gap-4">
          <div className="flex flex-wrap items-center gap-3 text-sm">
            <StatusChip status={tool.status} />
            <p>
              {tool.status === "pending"
                ? "Colleagues will see this tool once an owner approves it."
                : "An owner rejected this tool. Its creator can edit it to have it reviewed again."}
            </p>
          </div>
          <ReviewButtons tool={tool} />
        </div>
      )}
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
          {tool.examples_html && <Markdown title="Real examples" html={tool.examples_html} />}
          {tool.documentation_html && <Markdown title="Documentation" html={tool.documentation_html} />}
          {tool.images.length > 0 && (
            <section>
              <h2 className="mb-2 text-lg font-semibold">Screenshots</h2>
              <ToolImages images={tool.images} />
            </section>
          )}
          {tool.difficulty && (
            <section>
              <h2 className="mb-2 text-lg font-semibold">Difficulty</h2>
              <p className="text-sm">{DIFFICULTIES[tool.difficulty]}</p>
            </section>
          )}
          {(tool.documentation_url || tool.video_url) && (
            <section>
              <h2 className="mb-2 text-lg font-semibold">Learn more</h2>
              <ul className="flex flex-wrap gap-x-4 gap-y-2 text-sm">
                {tool.documentation_url && (
                  <li>
                    <ExternalLink href={tool.documentation_url}>Documentation</ExternalLink>
                  </li>
                )}
                {tool.video_url && (
                  <li>
                    <ExternalLink href={tool.video_url}>Video</ExternalLink>
                  </li>
                )}
              </ul>
            </section>
          )}
          {tool.roles.length > 0 && (
            <section>
              <h2 className="mb-2 text-lg font-semibold">Who it&apos;s for</h2>
              <p className="text-sm">{tool.roles.map(({ name }) => name).join(", ")}</p>
            </section>
          )}
          {tool.tags.length > 0 && (
            <section>
              <h2 className="mb-2 text-lg font-semibold">Tags</h2>
              <ul className="flex flex-wrap gap-x-4 gap-y-2 text-sm">
                {tool.tags.map(({ id, name }) => (
                  <li key={id}>
                    <Link href={`/tools?tag=${encodeURIComponent(name)}`} className="text-accent underline">
                      #{name}
                    </Link>
                  </li>
                ))}
              </ul>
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
          {tool.status === "approved" && <Comments key={tool.id} tool={tool} />}
        </div>
        {tool.status === "approved" && (
          <div className="min-w-0 space-y-8">
            <section>
              <h2 className="text-lg font-semibold">Rating</h2>
              <p className="mb-4 text-sm text-muted">
                {tool.ratings_count > 0 ? <AverageRating tool={tool} /> : "No ratings yet"}
              </p>
              <RateTool tool={tool} />
            </section>
            <section>
              <h2 className="text-lg font-semibold">Recommendations</h2>
              <p className="mb-4 text-sm text-muted">{recommendationSummary(tool)}</p>
              <Recommendations tool={tool} />
            </section>
          </div>
        )}
      </div>
    </>
  );
}

/** Laravel makes this HTML from Markdown and removes anything unsafe. */
function Markdown({ title, html }: { title: string; html: string }) {
  return (
    <section>
      <h2 className="mb-2 text-lg font-semibold">{title}</h2>
      <div className="panel markdown" dangerouslySetInnerHTML={{ __html: html }} />
    </section>
  );
}

function ExternalLink({ href, children }: { href: string; children: string }) {
  return (
    <a href={href} target="_blank" rel="noopener noreferrer" className="text-accent underline">
      {children}
    </a>
  );
}

function DeleteButton({ tool }: { tool: Tool }) {
  const router = useRouter();
  const { mutate } = useSWRConfig();
  const { busy, submit, message } = useSubmit();
  const { toast, confirm } = useFeedback();

  async function remove() {
    const sure = await confirm({
      title: `Delete ${tool.name}?`,
      text: "Its ratings, comments, recommendations and screenshots are deleted too. This can't be undone.",
      action: "Delete tool",
    });
    if (!sure) return;
    submit(async () => {
      await api(`/tools/${tool.id}`, { method: "DELETE" });
      await mutate(isToolListKey);
      toast(`${tool.name} deleted.`);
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
