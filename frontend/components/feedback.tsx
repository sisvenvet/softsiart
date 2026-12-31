"use client";

import {
  createContext,
  useCallback,
  useContext,
  useId,
  useLayoutEffect,
  useRef,
  useState,
  type ReactNode,
} from "react";

type Toast = { id: number; text: string };
type Question = { title: string; text: string; action: string };
type Feedback = { toast: (text: string) => void; confirm: (question: Question) => Promise<boolean> };

const TOAST_DURATION = 6000;

const FeedbackContext = createContext<Feedback | null>(null);

const ToastContext = createContext<{
  toasts: Toast[];
  dismiss: (id: number) => void;
  topDialog: string | undefined;
  enterDialog: (id: string) => () => void;
} | null>(null);

function useToasts() {
  const context = useContext(ToastContext);
  if (!context) throw new Error("Dialog must be used inside FeedbackProvider");
  return context;
}

/** Short confirmations and "are you sure?" questions. */
export function useFeedback(): Feedback {
  const feedback = useContext(FeedbackContext);
  if (!feedback) throw new Error("useFeedback must be used inside FeedbackProvider");
  return feedback;
}

export function FeedbackProvider({ children }: { children: ReactNode }) {
  const nextId = useRef(0);
  const [toasts, setToasts] = useState<Toast[]>([]);
  const [openDialogs, setOpenDialogs] = useState<string[]>([]);
  const [question, setQuestion] = useState<(Question & { answer: (yes: boolean) => void }) | null>(null);

  const dismiss = useCallback((id: number) => {
    setToasts((all) => all.filter((toast) => toast.id !== id));
  }, []);

  const enterDialog = useCallback((id: string) => {
    setOpenDialogs((ids) => [...ids, id]);
    return () => setOpenDialogs((ids) => ids.filter((other) => other !== id));
  }, []);

  const [feedback] = useState<Feedback>(() => ({
    toast(text) {
      const id = nextId.current++;
      setToasts((all) => [...all, { id, text }]);
      setTimeout(() => dismiss(id), TOAST_DURATION);
    },
    confirm: (asked) => new Promise((answer) => setQuestion({ ...asked, answer })),
  }));

  function answer(yes: boolean) {
    question?.answer(yes);
    setQuestion(null);
  }

  return (
    <FeedbackContext value={feedback}>
      <ToastContext value={{ toasts, dismiss, topDialog: openDialogs.at(-1), enterDialog }}>
        {children}
        {question && (
          <Dialog title={question.title} onClose={() => answer(false)}>
            <p className="mb-6">{question.text}</p>
            <div className="flex flex-wrap justify-end gap-3">
              <button type="button" className="btn" onClick={() => answer(false)}>
                Cancel
              </button>
              <button type="button" className="btn btn-danger" onClick={() => answer(true)}>
                {question.action}
              </button>
            </div>
          </Dialog>
        )}
        <Toasts />
      </ToastContext>
    </FeedbackContext>
  );
}

/**
 * The page and every dialog have their own, because nothing outside an open dialog can be clicked.
 * Only the one on top shows the messages. The others stay empty but present, because screen readers
 * only announce changes to a region they know.
 */
function Toasts({ dialogId }: { dialogId?: string }) {
  const { toasts, dismiss, topDialog } = useToasts();

  return (
    <div
      role="status"
      aria-label="Notifications"
      className="pointer-events-none fixed inset-x-4 bottom-4 z-50 flex flex-col items-center gap-2 sm:left-auto sm:items-end"
    >
      {topDialog === dialogId &&
        toasts.map(({ id, text }) => (
          <div
            key={id}
            className="toast pointer-events-auto flex max-w-sm items-center gap-3 rounded-lg bg-ink py-2 pr-2 pl-4 text-sm text-white shadow-lg"
          >
            <span className="min-w-0 break-words">{text}</span>
            <button
              type="button"
              aria-label="Dismiss"
              className="size-8 shrink-0 cursor-pointer rounded-md text-lg leading-none hover:bg-white/15"
              onClick={() => dismiss(id)}
            >
              ×
            </button>
          </div>
        ))}
    </div>
  );
}

/** A modal window. The browser's own dialog keeps focus inside, closes on Escape and returns focus. */
export function Dialog({
  title,
  wide,
  onClose,
  children,
}: {
  title: string;
  /** For long forms. Fills the screen on phones. */
  wide?: boolean;
  onClose: () => void;
  children: ReactNode;
}) {
  const ref = useRef<HTMLDialogElement>(null);
  const titleId = useId();
  const { enterDialog } = useToasts();

  // A layout effect closes the dialog while it is still on the page, which is what returns focus.
  useLayoutEffect(() => {
    const dialog = ref.current;
    dialog?.showModal();
    return () => dialog?.close();
  }, []);

  useLayoutEffect(() => enterDialog(titleId), [enterDialog, titleId]);

  return (
    <dialog
      ref={ref}
      aria-labelledby={titleId}
      className={`m-auto bg-surface p-6 text-ink shadow-xl backdrop:bg-ink/50 ${
        wide
          ? "h-dvh max-h-none w-full max-w-none sm:h-auto sm:max-h-[calc(100dvh-3rem)] sm:w-[calc(100%-3rem)] sm:max-w-5xl sm:rounded-lg"
          : "w-[calc(100%-2rem)] max-w-md rounded-lg"
      }`}
      onKeyDown={(event) => {
        if (event.key !== "Escape") return;
        // Browsers close a dialog on the second Escape even if the first one was cancelled.
        event.preventDefault();
        onClose();
      }}
      onCancel={(event) => {
        event.preventDefault();
        onClose();
      }}
    >
      <h2 id={titleId} className="mb-3 text-lg font-semibold break-words">
        {title}
      </h2>
      {children}
      <Toasts dialogId={titleId} />
    </dialog>
  );
}
