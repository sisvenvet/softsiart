"use client";

import { useSWRConfig } from "swr";
import { api } from "@/lib/api";
import { isToolKey } from "@/lib/keys";
import type { Tool } from "@/lib/types";
import { useSubmit } from "@/lib/use-submit";
import { useFeedback } from "./feedback";
import { ErrorMessage } from "./ui";

const SCORES = [1, 2, 3, 4, 5];

/** For example "★ 4.3 (3)". Shows nothing until someone rates the tool. */
export function AverageRating({ tool }: { tool: Tool }) {
  if (tool.average_rating === null) return null;
  const average = tool.average_rating.toFixed(1);
  const people = `${tool.ratings_count} ${tool.ratings_count === 1 ? "rating" : "ratings"}`;

  return (
    <span className="whitespace-nowrap">
      <span aria-hidden="true">
        <span className="text-warm-dark">★</span> {average} ({tool.ratings_count})
      </span>
      <span className="sr-only">
        Rated {average} out of 5, {people}
      </span>
    </span>
  );
}

export function RateTool({ tool }: { tool: Tool }) {
  const { mutate } = useSWRConfig();
  const { busy, submit, fieldError, message } = useSubmit();
  const { toast } = useFeedback();
  const mine = tool.my_rating;
  const path = `/tools/${tool.id}/rating`;

  function rate(score: number) {
    submit(async () => {
      await api(path, { method: "PUT", body: { score } });
      await mutate(isToolKey);
      toast(`You rated ${tool.name} ${score} out of 5.`);
    });
  }

  function remove() {
    submit(async () => {
      await api(path, { method: "DELETE" });
      await mutate(isToolKey);
      toast("Rating removed.");
    });
  }

  return (
    <div className="panel">
      <ErrorMessage>{message ?? fieldError("score")}</ErrorMessage>
      <p id="your-rating" className="text-sm font-medium">
        {mine ? `Your rating: ${mine} out of 5` : "Rate this tool"}
      </p>
      <div className="mt-1 flex flex-wrap items-center gap-3">
        <div role="group" aria-labelledby="your-rating" className="flex">
          {SCORES.map((score) => (
            <button
              key={score}
              type="button"
              aria-label={`${score} out of 5`}
              aria-pressed={score === mine}
              disabled={busy}
              onClick={() => rate(score)}
              className={`size-10 cursor-pointer rounded-md text-2xl leading-none hover:bg-warm disabled:cursor-default ${
                mine && score <= mine ? "text-warm-dark" : "text-field"
              }`}
            >
              <span aria-hidden="true">{mine && score <= mine ? "★" : "☆"}</span>
            </button>
          ))}
        </div>
        {mine && (
          <button type="button" className="btn" disabled={busy} onClick={remove}>
            Remove rating
          </button>
        )}
      </div>
    </div>
  );
}
