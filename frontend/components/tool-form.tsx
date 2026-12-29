"use client";

import { useRouter } from "next/navigation";
import type { SubmitEvent } from "react";
import useSWR, { useSWRConfig } from "swr";
import { api } from "@/lib/api";
import { isToolKey } from "@/lib/keys";
import { TOOL_TYPES, type Category, type Item, type Tool } from "@/lib/types";
import { useSubmit } from "@/lib/use-submit";
import { CheckboxGroup, ErrorMessage, Field, Loading } from "./ui";

export function ToolForm({ tool }: { tool?: Tool }) {
  const router = useRouter();
  const { mutate } = useSWRConfig();
  const { data: categories, error } = useSWR<Item<Category[]>, Error>("/categories");
  const { busy, submit, fieldError, message } = useSubmit();

  if (error) return <ErrorMessage>{error.message}</ErrorMessage>;
  if (!categories) return <Loading />;

  function handleSubmit(event: SubmitEvent<HTMLFormElement>) {
    event.preventDefault();
    const form = event.currentTarget;
    const data = new FormData(form);
    const body = {
      ...Object.fromEntries(data),
      category_ids: data.getAll("category_ids").map(Number),
    };

    submit(async () => {
      const saved = await api<Item<Tool>>(tool ? `/tools/${tool.id}` : "/tools", {
        method: tool ? "PUT" : "POST",
        body,
      });
      // Next.js keeps visited pages in memory, so an old draft would reappear here.
      if (!tool) form.reset();
      await mutate(isToolKey);
      router.push(`/tools/${saved.data.id}`);
    });
  }

  return (
    <form onSubmit={handleSubmit} className="panel max-w-2xl space-y-5">
      <ErrorMessage>{message}</ErrorMessage>
      <Field id="name" label="Name" error={fieldError("name")}>
        <input id="name" name="name" className="input" defaultValue={tool?.name} maxLength={255} required />
      </Field>
      <Field id="url" label="Link" error={fieldError("url")}>
        <input
          id="url"
          name="url"
          type="url"
          className="input"
          placeholder="https://"
          defaultValue={tool?.url}
          maxLength={255}
          required
        />
      </Field>
      <Field id="type" label="Type" error={fieldError("type")}>
        <select id="type" name="type" className="input" defaultValue={tool?.type ?? "tool"}>
          {Object.entries(TOOL_TYPES).map(([value, label]) => (
            <option key={value} value={value}>
              {label}
            </option>
          ))}
        </select>
      </Field>
      <CheckboxGroup
        legend="Categories (choose 1 to 5)"
        name="category_ids"
        options={categories.data.map(({ id, name }) => ({ value: id, label: name }))}
        selected={tool?.categories.map(({ id }) => id) ?? []}
        error={fieldError("category_ids")}
      />
      <Field
        id="description"
        label="What it does"
        error={fieldError("description")}
      >
        <textarea
          id="description"
          name="description"
          rows={4}
          className="input"
          defaultValue={tool?.description}
          maxLength={5000}
          required
        />
      </Field>
      <Field
        id="how_to_use"
        label="How to use it (optional)"
        hint="Setup steps, access details or a good first prompt. Don't include passwords or keys."
        error={fieldError("how_to_use")}
      >
        <textarea
          id="how_to_use"
          name="how_to_use"
          rows={4}
          className="input"
          defaultValue={tool?.how_to_use ?? ""}
          maxLength={10000}
        />
      </Field>
      <div className="flex gap-3">
        <button className="btn btn-primary" disabled={busy}>
          {tool ? "Save changes" : "Share tool"}
        </button>
        <button type="button" className="btn" onClick={() => router.back()}>
          Cancel
        </button>
      </div>
    </form>
  );
}
