import Link from "next/link";
import { TOOL_TYPES, type Tool } from "@/lib/types";
import { AverageRating } from "./rating";
import { StatusChip } from "./tool-status";

export function ToolGrid({ tools }: { tools: Tool[] }) {
  return (
    <ul className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
      {tools.map((tool) => (
        <li key={tool.id} className="panel relative flex min-w-0 flex-col hover:border-accent hover:shadow-md motion-safe:transition-shadow">
          <div className="mb-1 flex items-center justify-between gap-2">
            <p className="text-xs font-medium text-muted">{TOOL_TYPES[tool.type]}</p>
            {tool.status !== "approved" && <StatusChip status={tool.status} />}
          </div>
          <h3 className="text-lg font-semibold break-words">
            <Link href={`/tools/${tool.id}`} className="after:absolute after:inset-0">
              {tool.name}
            </Link>
          </h3>
          <p className="mt-2 mb-4 line-clamp-3 text-sm break-words">{tool.description}</p>
          {tool.categories.length > 0 && (
            <ul aria-label="Categories" className="mb-3 flex flex-wrap gap-1.5">
              {tool.categories.map(({ id, name }) => (
                <li key={id} className="chip chip-warm min-w-0 break-words">
                  {name}
                </li>
              ))}
            </ul>
          )}
          {tool.tags.length > 0 && (
            <p className="mb-2 text-sm break-words text-muted">
              {tool.tags.map(({ name }) => `#${name}`).join(" ")}
            </p>
          )}
          <div className="mt-auto flex justify-between gap-3 border-t border-line pt-3 text-sm text-muted">
            <p>{recommendationSummary(tool)}</p>
            <AverageRating tool={tool} />
          </div>
        </li>
      ))}
    </ul>
  );
}

export function recommendationSummary(tool: Tool): string {
  const total = tool.recommendations_count;
  if (total === 0) return "No recommendations yet";
  const mine = tool.recommended_for_my_role_count;
  return `${total} ${total === 1 ? "recommendation" : "recommendations"}, ${mine} for your role`;
}
