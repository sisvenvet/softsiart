"use client";

import { useState } from "react";
import { ApiError } from "./api";

/** Tracks the busy state and errors of a form or button that calls the API. */
export function useSubmit() {
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState<ApiError | null>(null);

  async function submit(action: () => Promise<unknown>) {
    setBusy(true);
    setError(null);
    try {
      await action();
    } catch (cause) {
      setError(
        cause instanceof ApiError
          ? cause
          : new ApiError(0, "Could not connect. Check your connection and try again."),
      );
    } finally {
      setBusy(false);
    }
  }

  function fieldError(name: string): string | undefined {
    const key = Object.keys(error?.errors ?? {}).find(
      (key) => key === name || key.startsWith(`${name}.`),
    );
    return key && error?.errors[key][0];
  }

  // Validation problems are shown next to their fields instead.
  const message = error && error.status !== 422 ? error.message : null;

  return { busy, submit, fieldError, message };
}
