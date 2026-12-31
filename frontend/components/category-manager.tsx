"use client";

import { useState, type SubmitEvent } from "react";
import useSWR, { useSWRConfig } from "swr";
import { api } from "@/lib/api";
import { isToolKey } from "@/lib/keys";
import type { Category, Item } from "@/lib/types";
import { useSubmit } from "@/lib/use-submit";
import { Dialog, useFeedback } from "./feedback";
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
  const { toast } = useFeedback();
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
      toast(`${name} added.`);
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
  const { busy, submit, message } = useSubmit();
  const { toast, confirm } = useFeedback();
  const [renaming, setRenaming] = useState(false);
  const count = category.tools_count ?? 0;

  async function remove() {
    const sure = await confirm({
      title: `Delete ${category.name}?`,
      text: "The tools in this category are kept.",
      action: "Delete category",
    });
    if (!sure) return;
    submit(async () => {
      await api(`/categories/${category.id}`, { method: "DELETE" });
      toast(`${category.name} deleted.`);
      await refresh();
    });
  }

  return (
    <li className="space-y-3 py-4">
      <div className="flex flex-wrap items-center gap-3">
        <div className="min-w-0 flex-1">
          <p className="font-medium break-words">{category.name}</p>
          <p className="text-sm text-muted">
            {count} {count === 1 ? "tool" : "tools"}
          </p>
        </div>
        <button className="btn" aria-label={`Rename ${category.name}`} onClick={() => setRenaming(true)}>
          Rename
        </button>
        <button
          className="btn btn-danger"
          aria-label={`Delete ${category.name}`}
          disabled={busy}
          onClick={remove}
        >
          Delete
        </button>
      </div>
      <ErrorMessage>{message}</ErrorMessage>
      {renaming && <RenameDialog category={category} onClose={() => setRenaming(false)} />}
    </li>
  );
}

function RenameDialog({ category, onClose }: { category: Category; onClose: () => void }) {
  const refresh = useRefresh();
  const { busy, submit, fieldError, message } = useSubmit();
  const { toast } = useFeedback();

  function rename(event: SubmitEvent<HTMLFormElement>) {
    event.preventDefault();
    const name = new FormData(event.currentTarget).get("name");

    submit(async () => {
      await api(`/categories/${category.id}`, { method: "PUT", body: { name } });
      await refresh();
      toast("Category renamed.");
      onClose();
    });
  }

  return (
    <Dialog title={`Rename ${category.name}`} onClose={onClose}>
      <form onSubmit={rename} className="space-y-5">
        <ErrorMessage>{message}</ErrorMessage>
        <Field id="category-name" label="Name" error={fieldError("name")}>
          <input
            id="category-name"
            name="name"
            className="input"
            defaultValue={category.name}
            maxLength={255}
            required
          />
        </Field>
        <div className="flex justify-end gap-3">
          <button type="button" className="btn" onClick={onClose}>
            Cancel
          </button>
          <button className="btn btn-primary" disabled={busy}>
            Save
          </button>
        </div>
      </form>
    </Dialog>
  );
}
