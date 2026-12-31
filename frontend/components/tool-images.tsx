"use client";

import { useState, type ChangeEvent } from "react";
import { useSWRConfig } from "swr";
import { api } from "@/lib/api";
import { isToolKey } from "@/lib/keys";
import type { Tool, ToolImage } from "@/lib/types";
import { useSubmit } from "@/lib/use-submit";
import { useFeedback } from "./feedback";
import { ErrorMessage, Field } from "./ui";

// Laravel checks the same limits in ToolImageRequest.
const MAX_IMAGES = 6;
const MAX_MEGABYTES = 5;
const TYPES = ["image/jpeg", "image/png", "image/webp", "image/gif"];

export function ToolImages({ images }: { images: ToolImage[] }) {
  return (
    <ul className="grid gap-3 sm:grid-cols-2">
      {images.map((image) => (
        <li key={image.id}>
          <a href={image.url} target="_blank" rel="noopener noreferrer">
            <Picture image={image} className="h-48 w-full" />
          </a>
        </li>
      ))}
    </ul>
  );
}

function Picture({ image, className }: { image: ToolImage; className: string }) {
  return (
    // Images need the visitor's session, so Next.js can't fetch and optimise them.
    // eslint-disable-next-line @next/next/no-img-element
    <img
      src={image.url}
      alt={image.name}
      loading="lazy"
      className={`rounded-md border border-line bg-surface object-contain ${className}`}
    />
  );
}

/** Chosen files are uploaded by the tool form after the tool itself is saved. */
export function ImageField({
  tool,
  files,
  onChange,
  error,
}: {
  tool?: Tool;
  files: File[];
  onChange: (files: File[]) => void;
  error?: string;
}) {
  const [problem, setProblem] = useState<string>();
  const saved = tool?.images ?? [];

  function choose(event: ChangeEvent<HTMLInputElement>) {
    const chosen = [...files, ...(event.target.files ?? [])];
    // Lets the same file be chosen again after it is removed.
    event.target.value = "";

    if (chosen.some(({ type }) => !TYPES.includes(type))) {
      setProblem("Choose JPG, PNG, WebP or GIF images.");
    } else if (chosen.some(({ size }) => size > MAX_MEGABYTES * 1024 * 1024)) {
      setProblem(`Each image can be at most ${MAX_MEGABYTES} MB.`);
    } else if (saved.length + chosen.length > MAX_IMAGES) {
      setProblem(`A tool can have at most ${MAX_IMAGES} images.`);
    } else {
      setProblem(undefined);
      onChange(chosen);
    }
  }

  return (
    <div className="space-y-3">
      <Field
        id="images"
        label="Screenshots (optional)"
        hint={`Up to ${MAX_IMAGES} images, ${MAX_MEGABYTES} MB each.`}
        error={problem ?? error}
      >
        <input id="images" type="file" accept={TYPES.join(",")} multiple className="input" onChange={choose} />
      </Field>
      {(saved.length > 0 || files.length > 0) && (
        <ul className="space-y-2 text-sm">
          {tool && saved.map((image) => <SavedImage key={image.id} toolId={tool.id} image={image} />)}
          {files.map((file, index) => (
            <li key={`${file.name}-${index}`} className="flex items-center gap-3">
              <span className="min-w-0 flex-1 break-words">{file.name} (not saved yet)</span>
              <button
                type="button"
                className="btn"
                aria-label={`Remove ${file.name}`}
                onClick={() => onChange(files.filter((other) => other !== file))}
              >
                Remove
              </button>
            </li>
          ))}
        </ul>
      )}
    </div>
  );
}

function SavedImage({ toolId, image }: { toolId: number; image: ToolImage }) {
  const { mutate } = useSWRConfig();
  const { busy, submit, message } = useSubmit();
  const { toast, confirm } = useFeedback();

  async function remove() {
    const sure = await confirm({
      title: "Delete this screenshot?",
      text: `${image.name} is deleted straight away, even if you don't save the form.`,
      action: "Delete",
    });
    if (!sure) return;
    submit(async () => {
      await api(`/tools/${toolId}/images/${image.id}`, { method: "DELETE" });
      await mutate(isToolKey);
      toast("Screenshot deleted.");
    });
  }

  return (
    <li>
      <div className="flex items-center gap-3">
        <Picture image={image} className="h-14 w-20" />
        <span className="min-w-0 flex-1 break-words">{image.name}</span>
        <button
          type="button"
          className="btn btn-danger"
          aria-label={`Delete ${image.name}`}
          disabled={busy}
          onClick={remove}
        >
          Delete
        </button>
      </div>
      <ErrorMessage>{message}</ErrorMessage>
    </li>
  );
}
