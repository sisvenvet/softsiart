export class ApiError extends Error {
  constructor(
    readonly status: number,
    message: string,
    readonly errors: Record<string, string[]> = {},
  ) {
    super(message);
  }
}

type Options = { method?: "GET" | "POST" | "PUT" | "PATCH" | "DELETE"; body?: unknown };

function csrfToken(): string | null {
  const match = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]*)/);
  return match ? decodeURIComponent(match[1]) : null;
}

async function send(path: string, { method = "GET", body }: Options, renewToken = false) {
  const headers: Record<string, string> = { Accept: "application/json" };

  if (method !== "GET") {
    if (renewToken || !csrfToken()) await fetch("/sanctum/csrf-cookie");
    headers["X-XSRF-TOKEN"] = csrfToken() ?? "";
  }
  // The browser sets the type of file uploads itself.
  const upload = body instanceof FormData;
  if (body !== undefined && !upload) headers["Content-Type"] = "application/json";

  return fetch(`/api/v1${path}`, {
    method,
    headers,
    body: body === undefined || upload ? body : JSON.stringify(body),
  });
}

export async function api<T = void>(path: string, options: Options = {}): Promise<T> {
  let response = await send(path, options);

  // 419 means the CSRF token expired, for example after a long break.
  if (response.status === 419) response = await send(path, options, true);

  if (response.status === 204) return undefined as T;

  const payload = await response.json().catch(() => null);

  if (!response.ok) {
    const message =
      response.status >= 500 || !payload?.message
        ? "The server could not be reached or had a problem. Try again in a moment."
        : payload.message;
    throw new ApiError(response.status, message, payload?.errors);
  }

  return payload as T;
}
