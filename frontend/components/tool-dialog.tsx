"use client";

import { useRouter } from "next/navigation";
import { useRef, useState } from "react";
import type { Tool } from "@/lib/types";
import { Dialog, useFeedback } from "./feedback";
import { ToolForm } from "./tool-form";

export function ShareToolButton() {
  const router = useRouter();
  const [open, setOpen] = useState(false);

  return (
    <>
      <button type="button" className="btn btn-primary" onClick={() => setOpen(true)}>
        Share a tool
      </button>
      {open && (
        <ToolDialog
          title="Share a tool"
          onClose={() => setOpen(false)}
          onSaved={(tool) => {
            setOpen(false);
            router.push(`/tools/${tool.id}`);
          }}
        />
      )}
    </>
  );
}

export function EditToolButton({ tool }: { tool: Tool }) {
  const [open, setOpen] = useState(false);

  return (
    <>
      <button type="button" className="btn" onClick={() => setOpen(true)}>
        Edit
      </button>
      {open && (
        <ToolDialog
          title={`Edit ${tool.name}`}
          tool={tool}
          onClose={() => setOpen(false)}
          onSaved={() => setOpen(false)}
        />
      )}
    </>
  );
}

function ToolDialog({
  title,
  tool,
  onClose,
  onSaved,
}: {
  title: string;
  tool?: Tool;
  onClose: () => void;
  onSaved: (tool: Tool) => void;
}) {
  const { confirm } = useFeedback();
  const changed = useRef(false);

  // The form is long, so one press of Escape must not throw the text away.
  async function close() {
    const sure =
      !changed.current ||
      (await confirm({
        title: "Close without saving?",
        text: "What you typed will be lost.",
        action: "Close without saving",
      }));
    if (sure) onClose();
  }

  return (
    <Dialog title={title} wide onClose={close}>
      <div onChange={() => (changed.current = true)}>
        <ToolForm tool={tool} dialog={{ onCancel: close, onSaved }} />
      </div>
    </Dialog>
  );
}
