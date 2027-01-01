const startsWith = (key: unknown, ...prefixes: string[]) =>
  typeof key === "string" && prefixes.some((prefix) => key.startsWith(prefix));

/** Matches every cached tool list, tool, recommendation list and comment list, also in the admin panel. */
export const isToolKey = (key: unknown) => startsWith(key, "/tools", "/admin/tools");

export const isToolListKey = (key: unknown) => startsWith(key, "/tools?", "/admin/tools?");

export const isCommentKey = (toolId: number) => (key: unknown) => startsWith(key, `/tools/${toolId}/comments`);
