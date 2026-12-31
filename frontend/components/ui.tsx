import { cloneElement, isValidElement, type ReactElement, type ReactNode } from "react";

export function Loading() {
  return (
    <p role="status" className="py-10 text-muted">
      Loading…
    </p>
  );
}

export function ErrorMessage({ children }: { children: ReactNode }) {
  if (!children) return null;
  return (
    <p role="alert" className="rounded-md bg-danger-soft px-3 py-2 text-sm text-danger">
      {children}
    </p>
  );
}

/** The person's initials. Decorative, so the name must also be written next to it. */
export function Avatar({ name, large }: { name: string; large?: boolean }) {
  const words = name.trim().split(/\s+/);
  const initials = [words[0], words.length > 1 ? words[words.length - 1] : ""]
    .map((word) => Array.from(word)[0] ?? "")
    .join("")
    .toUpperCase();

  return (
    <span
      aria-hidden="true"
      className={`flex shrink-0 items-center justify-center rounded-full bg-accent-soft font-semibold text-accent-dark ${large ? "size-16 text-xl" : "size-8 text-xs"}`}
    >
      {initials}
    </span>
  );
}

export function PageTitle({ children, action }: { children: ReactNode; action?: ReactNode }) {
  return (
    <div className="mb-6 flex flex-wrap items-center justify-between gap-3">
      <h1 className="min-w-0 text-2xl font-semibold tracking-tight break-words">{children}</h1>
      {action}
    </div>
  );
}

/** Only for the eye: the field itself tells screen readers that it is required. */
export function RequiredMark() {
  return (
    <span aria-hidden="true" className="text-danger">
      {" *"}
    </span>
  );
}

export function Field({
  label,
  required,
  hint,
  error,
  id,
  children,
}: {
  label: string;
  /** Shows a * after the label. The field needs its own required attribute. */
  required?: boolean;
  hint?: string;
  error?: string;
  id: string;
  children: ReactNode;
}) {
  const describedBy = [hint && `${id}-hint`, error && `${id}-error`].filter(Boolean).join(" ") || undefined;
  // Links the hint and error to the field for screen readers. Fields inside a wrapper are left alone.
  const field =
    isValidElement(children) && children.type !== "div"
      ? cloneElement(children as ReactElement<Record<string, unknown>>, {
          "aria-describedby": describedBy,
          "aria-invalid": error ? true : undefined,
        })
      : children;

  return (
    <div>
      <label htmlFor={id} className="mb-1 block text-sm font-medium">
        {label}
        {required && <RequiredMark />}
      </label>
      {field}
      {hint && <p id={`${id}-hint`} className="mt-1 text-sm text-muted">{hint}</p>}
      {error && (
        <p id={`${id}-error`} role="alert" className="mt-1 text-sm break-words text-danger">
          {error}
        </p>
      )}
    </div>
  );
}

export function CheckboxGroup({
  legend,
  required,
  name,
  options,
  selected,
  limit,
  error,
}: {
  legend: string;
  required?: boolean;
  name: string;
  options: { value: string | number; label: string }[];
  /** What is ticked at the start or, with a limit, right now. */
  selected: (string | number)[];
  limit?: { max: number; onToggle: (value: string | number) => void };
  error?: string;
}) {
  const full = limit !== undefined && selected.length >= limit.max;

  return (
    <fieldset>
      <legend className="mb-2 text-sm font-medium">
        {legend}
        {required && <RequiredMark />}
      </legend>
      <div className="flex flex-wrap gap-2">
        {options.map(({ value, label }) => (
          <label
            key={value}
            className="flex min-h-10 cursor-pointer items-center gap-2 rounded-md border border-field px-3 text-sm has-disabled:cursor-default has-disabled:border-line has-disabled:text-muted has-checked:border-accent has-checked:bg-accent-soft"
          >
            <input
              type="checkbox"
              name={name}
              value={value}
              {...(limit
                ? {
                    checked: selected.includes(value),
                    disabled: full && !selected.includes(value),
                    onChange: () => limit.onToggle(value),
                  }
                : { defaultChecked: selected.includes(value) })}
              className="accent-accent"
            />
            {label}
          </label>
        ))}
      </div>
      {limit && (
        <p role="status" className="mt-2 text-sm text-muted">
          {selected.length} of {limit.max} chosen.{full && " Untick one to choose another."}
        </p>
      )}
      {error && (
        <p role="alert" className="mt-1 text-sm text-danger">
          {error}
        </p>
      )}
    </fieldset>
  );
}

export function Pager({
  page,
  lastPage,
  onChange,
}: {
  page: number;
  lastPage: number;
  onChange: (page: number) => void;
}) {
  if (lastPage <= 1) return null;
  return (
    <nav aria-label="Pages" className="mt-6 flex items-center gap-3 text-sm">
      <button className="btn" disabled={page <= 1} onClick={() => onChange(page - 1)}>
        Previous
      </button>
      <span>
        Page {page} of {lastPage}
      </span>
      <button className="btn" disabled={page >= lastPage} onClick={() => onChange(page + 1)}>
        Next
      </button>
    </nav>
  );
}
