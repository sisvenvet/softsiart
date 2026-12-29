import { Field } from "./ui";

/** A new password and its confirmation, named the way Laravel's "confirmed" rule expects. */
export function NewPasswordFields({ label, error }: { label: string; error?: string }) {
  return (
    <>
      <Field id="password" label={label} hint="At least 8 characters." error={error}>
        <input
          id="password"
          name="password"
          type="password"
          className="input"
          autoComplete="new-password"
          required
        />
      </Field>
      <Field id="password_confirmation" label={`Repeat ${label.toLowerCase()}`}>
        <input
          id="password_confirmation"
          name="password_confirmation"
          type="password"
          className="input"
          autoComplete="new-password"
          required
        />
      </Field>
    </>
  );
}
