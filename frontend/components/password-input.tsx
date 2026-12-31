"use client";

import { useState, type ComponentProps } from "react";

/** A password field with a button that shows what was typed. Hidden until the person asks. */
export function PasswordInput(props: Omit<ComponentProps<"input">, "type" | "className">) {
  const [visible, setVisible] = useState(false);

  return (
    <div className="relative">
      <input
        {...props}
        type={visible ? "text" : "password"}
        className="input pr-16"
        // Keeps phones and spell checkers from changing or remembering a visible password.
        autoCapitalize="none"
        autoCorrect="off"
        spellCheck={false}
      />
      <button
        type="button"
        aria-label={visible ? "Hide password" : "Show password"}
        aria-controls={props.id}
        className="absolute inset-y-0 right-0 cursor-pointer rounded-md px-3 text-sm font-medium text-accent hover:text-accent-dark"
        onClick={() => setVisible(!visible)}
      >
        {visible ? "Hide" : "Show"}
      </button>
    </div>
  );
}
