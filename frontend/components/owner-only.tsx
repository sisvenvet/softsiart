"use client";

import type { ReactNode } from "react";
import { useMember } from "./app-shell";

/** Hides owner pages from others. The API enforces the same rule. */
export function OwnerOnly({ children }: { children: ReactNode }) {
  return useMember().role === "owner" ? children : <p>Only owners can open this page.</p>;
}
