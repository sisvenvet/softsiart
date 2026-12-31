"use client";

import Link from "next/link";
import { useRouter, useSearchParams } from "next/navigation";
import { useState } from "react";
import useSWR from "swr";
import { ROLES, TOOL_TYPES, type Category, type Item, type Page, type Tag, type Tool, type ToolRole } from "@/lib/types";
import { ToolGrid } from "./tool-card";
import { ShareToolButton } from "./tool-dialog";
import { ErrorMessage, Loading, PageTitle, Pager } from "./ui";

export function ToolList() {
  const router = useRouter();
  const params = useSearchParams();
  const query = params.toString();
  const { data, error } = useSWR<Page<Tool>, Error>(`/tools?${query}`, { keepPreviousData: true });
  const { data: categories } = useSWR<Item<Category[]>>("/categories");
  const { data: roles } = useSWR<Item<ToolRole[]>>("/roles");
  const { data: tags } = useSWR<Item<Tag[]>>("/tags");

  const [showFilters, setShowFilters] = useState(false);

  function change(name: string, value: string) {
    const next = new URLSearchParams(params);
    if (value) next.set(name, value);
    else next.delete(name);
    if (name !== "page") next.delete("page");
    router.push(`/tools?${next}`);
  }

  const filters = [
    {
      name: "type",
      label: "Type",
      all: "All types",
      options: Object.entries(TOOL_TYPES),
    },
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
    {
      name: "tag",
      label: "Tag",
      all: "All tags",
      options: tags?.data.map(({ name }) => [name, name]) ?? [],
    },
    {
      name: "recommended_for",
      label: "Recommended for",
      all: "Everyone",
      options: Object.entries(ROLES),
    },
    {
      name: "sort",
      label: "Sort by",
      all: "Newest",
      options: [
        ["recommended", "Most recommended"],
        ["name", "Name"],
      ],
    },
  ];

  const active = filters.filter(({ name }) => params.get(name)).length;

  return (
    <>
      <PageTitle
        action={<ShareToolButton />}
      >
        All tools
      </PageTitle>
      <div className="panel mb-6 space-y-3">
        <form
          role="search"
          onSubmit={(event) => {
            event.preventDefault();
            change("search", String(new FormData(event.currentTarget).get("search")).trim());
          }}
        >
          <label htmlFor="search" className="mb-1 block text-sm font-medium">
            Search
          </label>
          <div className="flex gap-2">
            <input
              key={params.get("search")}
              id="search"
              name="search"
              type="search"
              maxLength={100}
              className="input"
              defaultValue={params.get("search") ?? ""}
            />
            <button className="btn">Search</button>
          </div>
        </form>
        {/* Six filters would push the tools off a phone screen, so they start closed there. */}
        <button
          type="button"
          className="btn w-full sm:hidden"
          aria-expanded={showFilters}
          aria-controls="filters"
          onClick={() => setShowFilters(!showFilters)}
        >
          {showFilters ? "Hide filters" : "Filter and sort"}
          {active > 0 && ` (${active})`}
        </button>
        <div
          id="filters"
          className={`gap-3 sm:grid sm:grid-cols-3 lg:grid-cols-6 ${showFilters ? "grid" : "hidden"}`}
        >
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
      </div>
      {error ? (
        <ErrorMessage>{error.message}</ErrorMessage>
      ) : !data ? (
        <Loading />
      ) : data.data.length === 0 ? (
        <p className="py-6">
          No tools match.{" "}
          {query && (
            <Link href="/tools" className="text-accent underline">
              Clear filters
            </Link>
          )}
        </p>
      ) : (
        <>
          <div className="mb-4 flex items-center justify-between gap-4 text-sm">
            <p role="status" className="text-muted">
              {data.meta.total} {data.meta.total === 1 ? "tool" : "tools"}
            </p>
            {(active > 0 || params.get("search")) && (
              <Link href="/tools" className="text-accent underline">
                Clear filters
              </Link>
            )}
          </div>
          <ToolGrid tools={data.data} />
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
