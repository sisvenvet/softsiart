"use client";

import { useSWRConfig } from "swr";
import { api } from "@/lib/api";
import { isToolKey } from "@/lib/keys";
import { TOOL_STATUSES, type Tool, type ToolStatus } from "@/lib/types";
import { useSubmit } from "@/lib/use-submit";
import { useFeedback } from "./feedback";
import { ErrorMessage } from "./ui";

const STYLES: Record<ToolStatus, string> = {
  pending: "chip-warm",
  approved: "",
  rejected: "chip-danger",
};

export function StatusChip({ status }: { status: ToolStatus }) {
  return <span className={`chip ${STYLES[status]}`}>{TOOL_STATUSES[status]}</span>;
}

/** Lets an owner approve or reject a tool. */
export function ReviewButtons({ tool }: { tool: Tool }) {
  const { mutate } = useSWRConfig();
  const { busy, submit, message } = useSubmit();
  const { toast } = useFeedback();

  if (!tool.can.review) return null;

  function review(status: ToolStatus) {
    submit(async () => {
      await api(`/admin/tools/${tool.id}/status`, { method: "PUT", body: { status } });
      // Categories and tags only count approved tools.
      await mutate((key) => isToolKey(key) || key === "/categories" || key === "/tags");
      toast(`${tool.name} ${status}.`);
    });
  }

  return (
    <div className="space-y-2">
      <div className="flex flex-wrap gap-3">
        {tool.status !== "approved" && (
          <button
            type="button"
            className="btn btn-primary"
            aria-label={`Approve ${tool.name}`}
            disabled={busy}
            onClick={() => review("approved")}
          >
            Approve
          </button>
        )}
        {tool.status !== "rejected" && (
          <button
            type="button"
            className="btn btn-danger"
            aria-label={`Reject ${tool.name}`}
            disabled={busy}
            onClick={() => review("rejected")}
          >
            Reject
          </button>
        )}
      </div>
      <ErrorMessage>{message}</ErrorMessage>
    </div>
  );
}
