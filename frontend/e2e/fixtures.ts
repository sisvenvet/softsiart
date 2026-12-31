import { expect, test as base, type Page } from "@playwright/test";
import { startBackend, type Backend } from "./backend";

type TestFixtures = {
  isolation: void;
  /** Does something that sends a sign-in code, and returns the code. */
  codeAfter: (action: () => Promise<unknown>) => Promise<string>;
  /** Signs in as a demo account, or as any account with the password "password". */
  signIn: (email: string) => Promise<void>;
};

export const test = base.extend<TestFixtures, { backend: Backend }>({
  backend: [
    // Playwright requires this empty pattern when a fixture depends on no others.
    async ({}, provide) => {
      const backend = await startBackend();
      await provide(backend);
      backend.stop();
    },
    { scope: "worker" },
  ],
  isolation: [
    async ({ backend, context, page }, provide) => {
      const errors: string[] = [];
      page.on("pageerror", (error) => errors.push(error.message));

      await backend.reset();
      await context.route(/localhost:3000\/(api|sanctum)\//, async (route) => {
        const { pathname, search } = new URL(route.request().url());
        try {
          await route.fulfill({ response: await route.fetch({ url: backend.url + pathname + search }) });
        } catch (error) {
          // The browser may have left the page and cancelled the request meanwhile.
          if (!/already handled|disposed|closed/.test(String(error))) throw error;
        }
      });

      await provide();

      await page.goto("about:blank");
      await context.unrouteAll({ behavior: "ignoreErrors" });
      expect(errors).toEqual([]);
    },
    { auto: true },
  ],
  codeAfter: async ({ backend }, provide) => {
    await provide(async (action) => {
      const before = backend.codes().length;
      await action();
      await expect.poll(() => backend.codes().length).toBeGreaterThan(before);
      return backend.codes().at(-1)!;
    });
  },
  signIn: async ({ page, codeAfter }, provide) => {
    await provide(async (email) => {
      const code = await codeAfter(() => enterPassword(page, email));
      await enterCode(page, "Code from your email", code);
      await expect(page.getByRole("button", { name: "Sign out" })).toBeVisible();
    });
  },
});

export { expect };

export async function enterPassword(page: Page, email: string) {
  await page.goto("/login");
  await page.getByLabel("Email").fill(email);
  await page.locator("#password").fill("password");
  await page.getByRole("button", { name: "Sign in", exact: true }).click();
}

export async function enterCode(page: Page, label: string, code: string) {
  await page.getByLabel(label).fill(code);
  await page.getByRole("button", { name: "Sign in", exact: true }).click();
}

export async function signOut(page: Page) {
  await page.getByRole("button", { name: "Sign out" }).click();
  await expect(page).toHaveURL(/login/);
}

export async function openTools(page: Page) {
  await page.goto("/tools");
  await expect(toolNames(page).first()).toBeVisible();
}

export async function openTool(page: Page, name: string) {
  await openTools(page);
  await page.getByRole("link", { name, exact: true }).click();
  await expect(page.getByRole("heading", { level: 1, name })).toBeVisible();
}

/** Opens the form for a new tool and fills in everything that is required. */
export async function fillInTool(page: Page, tool: { name: string; link: string; category: string }) {
  await openTools(page);
  await page.getByRole("button", { name: "Share a tool" }).click();
  const form = dialog(page, "Share a tool");
  await form.getByRole("textbox", { name: "Name", exact: true }).fill(tool.name);
  await form.getByRole("textbox", { name: "Link", exact: true }).fill(tool.link);
  await form.getByRole("textbox", { name: "What it does", exact: true }).fill("Made by a test");
  await form.getByRole("checkbox", { name: tool.category }).check();
  return form;
}

export const toolNames = (page: Page) => page.locator("main h3");

export const dialog = (page: Page, name: string) => page.getByRole("dialog", { name });

export const toast = (page: Page, text: string) =>
  page.getByRole("status", { name: "Notifications" }).getByText(text, { exact: true });
