import Link from "next/link";
import { TOOL_TYPES, type Tool } from "@/lib/types";

export function ToolGrid({ tools }: { tools: Tool[] }) {
  return (
    <ul className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
      {tools.map((tool) => (
        <li key={tool.id} className="panel relative flex min-w-0 flex-col hover:border-accent">
          <h3 className="font-semibold break-words">
            <Link href={`/tools/${tool.id}`} className="after:absolute after:inset-0">
              {tool.name}
            </Link>
          </h3>
          <p className="mt-0.5 text-sm break-words text-muted">
            {[TOOL_TYPES[tool.type], ...tool.categories.map(({ name }) => name)].join(", ")}
          </p>
          <p className="mt-3 mb-4 line-clamp-3 text-sm break-words">{tool.description}</p>
          <p className="mt-auto text-sm text-accent-dark">{recommendationSummary(tool)}</p>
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
