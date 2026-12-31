"use client";

import { useRouter } from "next/navigation";
import { useEffect, useRef, useState, type KeyboardEvent, type ReactNode, type SubmitEvent } from "react";
import useSWR, { useSWRConfig } from "swr";
import { api } from "@/lib/api";
import { isToolKey } from "@/lib/keys";
import { DIFFICULTIES, TOOL_TYPES, type Category, type Item, type Tool, type ToolRole } from "@/lib/types";
import { useSubmit } from "@/lib/use-submit";
import { useMember } from "./app-shell";
import { useFeedback } from "./feedback";
import { ImageField } from "./tool-images";
import { CheckboxGroup, ErrorMessage, Field, Loading, RequiredMark } from "./ui";

// Laravel checks the same limit in ToolRequest.
const MAX_CATEGORIES = 5;

/** Shown on its own page, or in a dialog that decides what happens afterwards. */
export function ToolForm({
  tool,
  dialog,
}: {
  tool?: Tool;
  dialog?: { onCancel: () => void; onSaved: (tool: Tool) => void };
}) {
  const router = useRouter();
  const { mutate } = useSWRConfig();
  const { role } = useMember();
  const { data: categories, error: categoriesError } = useSWR<Item<Category[]>, Error>("/categories");
  const { data: roles, error: rolesError } = useSWR<Item<ToolRole[]>, Error>("/roles");
  const [categoryIds, setCategoryIds] = useState(tool?.categories.map(({ id }) => id) ?? []);
  const [newImages, setNewImages] = useState<File[]>([]);
  // Set once a new tool is saved, so that retrying a failed image upload doesn't share it twice.
  const [savedId, setSavedId] = useState(tool?.id);
  const { busy, submit, fieldError, message } = useSubmit();
  const { toast } = useFeedback();
  const formRef = useRef<HTMLFormElement>(null);

  // The form is long, so a problem could otherwise appear out of sight.
  useEffect(() => {
    if (!busy) formRef.current?.querySelector('[role="alert"]')?.scrollIntoView({ block: "center" });
  }, [busy]);

  const error = categoriesError ?? rolesError;
  if (error) return <ErrorMessage>{error.message}</ErrorMessage>;
  if (!categories || !roles) return <Loading />;

  function handleSubmit(event: SubmitEvent<HTMLFormElement>) {
    event.preventDefault();
    const form = event.currentTarget;
    const data = new FormData(form);
    const body = {
      ...Object.fromEntries(data),
      category_ids: categoryIds,
      role_ids: data.getAll("role_ids").map(Number),
      tags: String(data.get("tags")).split(","),
    };

    submit(async () => {
      const saved = await api<Item<Tool>>(savedId ? `/tools/${savedId}` : "/tools", {
        method: savedId ? "PUT" : "POST",
        body,
      });
      setSavedId(saved.data.id);
      for (const image of newImages) {
        const upload = new FormData();
        upload.set("image", image);
        await api(`/tools/${saved.data.id}/images`, { method: "POST", body: upload });
        setNewImages((images) => images.filter((other) => other !== image));
      }
      // Next.js keeps visited pages in memory, so an old draft would reappear here.
      if (!tool) {
        form.reset();
        setSavedId(undefined);
        setCategoryIds([]);
      }
      await mutate((key) => key === "/tags" || isToolKey(key));
      const waiting = saved.data.status === "pending" && tool?.status !== "pending";
      toast(
        waiting
          ? `${saved.data.name} was sent to an owner for approval.`
          : tool
            ? "Changes saved."
            : `${saved.data.name} is now shared.`,
      );
      if (dialog) dialog.onSaved(saved.data);
      else router.push(`/tools/${saved.data.id}`);
    });
  }

  return (
    <form
      ref={formRef}
      onSubmit={handleSubmit}
      className="grid items-start gap-6 lg:grid-cols-[3fr_2fr]"
    >
      {message && (
        <div className="lg:col-span-2">
          <ErrorMessage>{message}</ErrorMessage>
        </div>
      )}
      <p className="text-sm text-muted lg:col-span-2">
        Fields marked with
        <RequiredMark /> are required.
      </p>
      <FormSection title="About the tool">
        <Field id="name" label="Name" required error={fieldError("name")}>
          <input
            id="name"
            name="name"
            className="input"
            defaultValue={tool?.name}
            maxLength={255}
            autoFocus={Boolean(dialog)}
            required
          />
        </Field>
        <Field id="url" label="Link" required error={fieldError("url")}>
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
        <Field id="type" label="Type" required error={fieldError("type")}>
          <select id="type" name="type" className="input" defaultValue={tool?.type ?? "tool"} required>
            {Object.entries(TOOL_TYPES).map(([value, label]) => (
              <option key={value} value={value}>
                {label}
              </option>
            ))}
          </select>
        </Field>
        <Field
          id="description"
          label="What it does"
          required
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
        <Field
          id="examples"
          label="Real examples (optional)"
          hint="Where it helped you, or links to examples. Markdown works here."
          error={fieldError("examples")}
        >
          <textarea
            id="examples"
            name="examples"
            rows={4}
            className="input"
            defaultValue={tool?.examples ?? ""}
            maxLength={10000}
          />
        </Field>
      </FormSection>
      <FormSection title="Help people find it" className="lg:row-span-2">
        <CheckboxGroup
          legend={`Categories (choose 1 to ${MAX_CATEGORIES})`}
          required
          name="category_ids"
          options={categories.data.map(({ id, name }) => ({ value: id, label: name }))}
          selected={categoryIds}
          limit={{
            max: MAX_CATEGORIES,
            onToggle: (value) =>
              setCategoryIds((ids) =>
                ids.includes(Number(value)) ? ids.filter((id) => id !== value) : [...ids, Number(value)],
              ),
          }}
          error={fieldError("category_ids")}
        />
        {role === "owner" && (
          <AddCategory
              full={categoryIds.length >= MAX_CATEGORIES}
              onAdded={(id) => setCategoryIds((ids) => (ids.length < MAX_CATEGORIES ? [...ids, id] : ids))}
            />
        )}
        <CheckboxGroup
          legend="Who is it for? (optional)"
          name="role_ids"
          options={roles.data.map(({ id, name }) => ({ value: id, label: name }))}
          selected={tool?.roles.map(({ id }) => id) ?? []}
          error={fieldError("role_ids")}
        />
        <Field
          id="tags"
          label="Tags (optional)"
          hint="Up to 10, separated by commas. For example: chat, code review"
          error={fieldError("tags")}
        >
          <input
            id="tags"
            name="tags"
            className="input"
            defaultValue={tool?.tags.map(({ name }) => name).join(", ")}
          />
        </Field>
        <Field id="difficulty" label="Difficulty (optional)" error={fieldError("difficulty")}>
          <select id="difficulty" name="difficulty" className="input" defaultValue={tool?.difficulty ?? ""}>
            <option value="">Not set</option>
            {Object.entries(DIFFICULTIES).map(([value, label]) => (
              <option key={value} value={value}>
                {label}
              </option>
            ))}
          </select>
        </Field>
      </FormSection>
      <FormSection title="Documentation and media">
        <Field id="documentation_url" label="Documentation link (optional)" error={fieldError("documentation_url")}>
          <input
            id="documentation_url"
            name="documentation_url"
            type="url"
            className="input"
            placeholder="https://"
            defaultValue={tool?.documentation_url ?? ""}
            maxLength={255}
          />
        </Field>
        <Field
          id="documentation"
          label="Documentation text (optional)"
          hint="Your own notes in Markdown, for example # Heading, **bold** or [link](https://example.com)."
          error={fieldError("documentation")}
        >
          <textarea
            id="documentation"
            name="documentation"
            rows={6}
            className="input"
            defaultValue={tool?.documentation ?? ""}
            maxLength={20000}
          />
        </Field>
        <Field id="video_url" label="Video link (optional)" error={fieldError("video_url")}>
          <input
            id="video_url"
            name="video_url"
            type="url"
            className="input"
            placeholder="https://"
            defaultValue={tool?.video_url ?? ""}
            maxLength={255}
          />
        </Field>
        <ImageField tool={tool} files={newImages} onChange={setNewImages} error={fieldError("image")} />
      </FormSection>
      <div
        className={`flex gap-3 lg:col-span-2 ${dialog ? "sticky -bottom-6 -mx-6 -mb-6 border-t border-line bg-surface px-6 py-4" : ""}`}
      >
        <button className="btn btn-primary" disabled={busy}>
          {tool ? "Save changes" : "Share tool"}
        </button>
        <button type="button" className="btn" onClick={dialog ? dialog.onCancel : () => router.back()}>
          Cancel
        </button>
      </div>
    </form>
  );
}

function FormSection({
  title,
  className = "",
  children,
}: {
  title: string;
  className?: string;
  children: ReactNode;
}) {
  return (
    <section className={`panel min-w-0 space-y-5 ${className}`}>
      <h2 className="text-lg font-semibold">{title}</h2>
      {children}
    </section>
  );
}

/** Not a form of its own, because it sits inside the tool form. */
function AddCategory({ full, onAdded }: { full: boolean; onAdded: (id: number) => void }) {
  const { mutate } = useSWRConfig();
  const { busy, submit, fieldError, message } = useSubmit();
  const { toast } = useFeedback();
  const [name, setName] = useState("");

  function add() {
    if (busy || !name.trim()) return;
    submit(async () => {
      const created = await api<Item<Category>>("/categories", { method: "POST", body: { name } });
      setName("");
      onAdded(created.data.id);
      await mutate("/categories");
      toast(`${created.data.name} added${full ? `, but not chosen: ${MAX_CATEGORIES} already are` : ""}.`);
    });
  }

  function handleKeyDown(event: KeyboardEvent<HTMLInputElement>) {
    if (event.key !== "Enter") return;
    // Enter would otherwise submit the whole tool form.
    event.preventDefault();
    add();
  }

  return (
    <div className="space-y-3">
      <ErrorMessage>{message}</ErrorMessage>
      <Field id="new-category" label="Add a new category (optional)" error={fieldError("name")}>
        <div className="flex gap-2">
          <input
            id="new-category"
            className="input"
            maxLength={255}
            value={name}
            onChange={(event) => setName(event.target.value)}
            onKeyDown={handleKeyDown}
          />
          <button type="button" className="btn" disabled={busy || !name.trim()} onClick={add}>
            Add
          </button>
        </div>
      </Field>
    </div>
  );
}
