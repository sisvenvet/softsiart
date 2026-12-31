import { useRouter, useSearchParams } from "next/navigation";
import { useEffect, useRef } from "react";

/** Keeps the filters of a list in the page address, so that they survive a reload and can be shared. */
export function useUrlFilters(path: string) {
  const router = useRouter();
  const params = useSearchParams();
  // The address changes a moment after a choice. A second quick choice must not undo the first.
  const latest = useRef(params.toString());

  useEffect(() => {
    latest.current = params.toString();
  }, [params]);

  function change(name: string, value: string) {
    const next = new URLSearchParams(latest.current);
    if (value) next.set(name, value);
    else next.delete(name);
    if (name !== "page") next.delete("page");
    latest.current = next.toString();
    router.push(`${path}?${next}`);
  }

  return { params, change };
}
