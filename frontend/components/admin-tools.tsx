"use client";

import Link from "next/link";
import useSWR from "swr";
import {
  TOOL_STATUSES,
  type Category,
  type Item,
  type Page,
  type Tool,
  type ToolRole,
  type ToolStatus,
} from "@/lib/types";
import { useUrlFilters } from "@/lib/use-url-filters";
import { ReviewButtons, StatusChip } from "./tool-status";
import { ErrorMessage, Loading, PageTitle, Pager } from "./ui";

type AdminTools = Page<Tool> & { counts: Record<ToolStatus, number> };

export function AdminTools() {
  const { params, change } = useUrlFilters("/admin");
  const { data, error } = useSWR<AdminTools, Error>(`/admin/tools?${params}`, { keepPreviousData: true });
  const { data: categories } = useSWR<Item<Category[]>>("/categories");
  const { data: roles } = useSWR<Item<ToolRole[]>>("/roles");

  const filters = [
    { name: "status", label: "Status", all: "Any status", options: Object.entries(TOOL_STATUSES) },
    {
      name: "category",
      label: "Category",
      all: "All categories",
      options: categories?.data.map(({ slug, name }) => [slug, name]) ?? [],
    },
    {
      name: "role",
      label: "For role",
      all: "All roles",
      options: roles?.data.map(({ slug, name }) => [slug, name]) ?? [],
    },
  ];

  return (
    <>
      <PageTitle>Manage tools</PageTitle>
      {data && (
        <dl className="mb-6 grid grid-cols-3 gap-3">
          {Object.entries(TOOL_STATUSES).map(([status, label]) => (
            <div key={status} className="panel flex flex-col-reverse">
              <dt className="text-sm text-muted">{label}</dt>
              <dd className="text-2xl font-semibold">{data.counts[status as ToolStatus]}</dd>
            </div>
          ))}
        </dl>
      )}
      <div className="panel mb-6 grid gap-3 sm:grid-cols-3">
        {filters.map(({ name, label, all, options }) => (
          <div key={name}>
            <label htmlFor={`filter-${name}`} className="mb-1 block text-sm font-medium">
              {label}
            </label>
            <select
              id={`filter-${name}`}
              className="input"
              value={params.get(name) ?? ""}
              onChange={(event) => change(name, event.target.value)}
            >
              <option value="">{all}</option>
              {options.map(([value, text]) => (
                <option key={value} value={value}>
                  {text}
                </option>
              ))}
            </select>
          </div>
        ))}
      </div>
      {error ? (
        <ErrorMessage>{error.message}</ErrorMessage>
      ) : !data ? (
        <Loading />
      ) : data.data.length === 0 ? (
        <p className="py-6">No tools match.</p>
      ) : (
        <>
          <ul className="panel divide-y divide-line py-0">
            {data.data.map((tool) => (
              <ToolRow key={tool.id} tool={tool} />
            ))}
          </ul>
          <Pager
            page={data.meta.current_page}
            lastPage={data.meta.last_page}
            onChange={(page) => change("page", String(page))}
          />
        </>
      )}
    </>
  );
}

function ToolRow({ tool }: { tool: Tool }) {
  const details = [
    tool.categories.map(({ name }) => name).join(", "),
    tool.roles.length > 0 && `For ${tool.roles.map(({ name }) => name).join(", ")}`,
  ].filter(Boolean);

  return (
    <li className="flex flex-wrap items-center justify-between gap-4 py-4">
      <div className="min-w-0 flex-1 basis-64">
        <div className="flex flex-wrap items-center gap-2">
          <Link href={`/tools/${tool.id}`} className="font-medium break-words text-accent-dark underline">
            {tool.name}
          </Link>
          <StatusChip status={tool.status} />
        </div>
        <p className="mt-1 text-sm text-muted">
          Shared by {tool.creator?.name ?? "a former colleague"} on{" "}
          {new Date(tool.created_at).toLocaleDateString("en-GB", { dateStyle: "medium" })}
        </p>
        {details.length > 0 && <p className="mt-1 text-sm break-words text-muted">{details.join(" · ")}</p>}
      </div>
      <ReviewButtons tool={tool} />
    </li>
  );
}
