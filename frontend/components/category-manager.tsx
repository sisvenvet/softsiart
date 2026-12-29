"use client";

import type { SubmitEvent } from "react";
import useSWR, { useSWRConfig } from "swr";
import { api } from "@/lib/api";
import { isToolKey } from "@/lib/keys";
import type { Category, Item } from "@/lib/types";
import { useSubmit } from "@/lib/use-submit";
import { ErrorMessage, Field, Loading, PageTitle } from "./ui";

export function CategoryManager() {
  const { data, error } = useSWR<Item<Category[]>, Error>("/categories");

  return (
    <>
      <PageTitle>Categories</PageTitle>
      <div className="max-w-2xl space-y-6">
        <NewCategory />
        {error ? (
          <ErrorMessage>{error.message}</ErrorMessage>
        ) : !data ? (
          <Loading />
        ) : (
          <ul className="panel divide-y divide-line py-0">
            {data.data.map((category) => (
              <CategoryRow key={category.id} category={category} />
            ))}
          </ul>
        )}
      </div>
    </>
  );
}

function useRefresh() {
  const { mutate } = useSWRConfig();
  // Tools show their category names, so they need refreshing too.
  return () => mutate((key) => key === "/categories" || isToolKey(key));
}

function NewCategory() {
  const refresh = useRefresh();
  const { busy, submit, fieldError, message } = useSubmit();

  function handleSubmit(event: SubmitEvent<HTMLFormElement>) {
    event.preventDefault();
    const form = event.currentTarget;
    const name = new FormData(form).get("name");

    submit(async () => {
      await api("/categories", { method: "POST", body: { name } });
      form.reset();
      await refresh();
    });
  }

  return (
    <form onSubmit={handleSubmit} className="space-y-3">
      <ErrorMessage>{message}</ErrorMessage>
      <Field id="new-category" label="New category" error={fieldError("name")}>
        <div className="flex gap-2">
          <input id="new-category" name="name" className="input" maxLength={255} required />
          <button className="btn btn-primary" disabled={busy}>
            Add
          </button>
        </div>
      </Field>
    </form>
  );
}

function CategoryRow({ category }: { category: Category }) {
  const refresh = useRefresh();
  const { busy, submit, fieldError, message } = useSubmit();
  const count = category.tools_count ?? 0;
  const path = `/categories/${category.id}`;

  function rename(event: SubmitEvent<HTMLFormElement>) {
    event.preventDefault();
    const name = new FormData(event.currentTarget).get("name");

    submit(async () => {
      await api(path, { method: "PUT", body: { name } });
      await refresh();
    });
  }

  function remove() {
    if (!window.confirm(`Delete ${category.name}? Its tools are kept.`)) return;
    submit(async () => {
      await api(path, { method: "DELETE" });
      await refresh();
    });
  }

  return (
    <li className="py-4">
      <form onSubmit={rename} className="flex flex-wrap items-center gap-2">
        <input
          name="name"
          aria-label={`Name of ${category.name}`}
          className="input min-w-40 flex-1"
          defaultValue={category.name}
          maxLength={255}
          required
        />
        <span className="w-16 text-sm text-muted">
          {count} {count === 1 ? "tool" : "tools"}
        </span>
        <button className="btn" disabled={busy}>
          Rename
        </button>
        <button type="button" className="btn btn-danger" disabled={busy} onClick={remove}>
          Delete
        </button>
      </form>
      <ErrorMessage>{message ?? fieldError("name")}</ErrorMessage>
    </li>
  );
}
