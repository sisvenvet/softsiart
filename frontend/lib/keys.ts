/** Matches every cached tool list, tool and recommendation list. */
export const isToolKey = (key: unknown) => typeof key === "string" && key.startsWith("/tools");

export const isToolListKey = (key: unknown) => typeof key === "string" && key.startsWith("/tools?");
