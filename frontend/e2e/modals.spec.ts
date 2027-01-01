import { dialog, expect, fillInTool, openTools, test, toast, toolNames } from "./fixtures";

test("the share modal takes the focus, closes with Cancel or Escape, and gives the focus back", async ({ page, signIn }) => {
  await signIn("owner@example.com");
  await openTools(page);
  const open = page.getByRole("button", { name: "Share a tool" });
  await open.click();
  const d = dialog(page, "Share a tool");
  await expect(d.getByRole("textbox", { name: "Name", exact: true })).toBeFocused();
  expect(await d.evaluate((el) => el.matches(":modal"))).toBe(true);
  await d.getByRole("button", { name: "Cancel" }).click();
  await expect(d).toHaveCount(0);
  await open.click();
  await expect(d).toBeVisible();
  await page.keyboard.press("Escape");
  await expect(d).toHaveCount(0);
  await expect(open).toBeFocused();
});

test("unsaved text is kept unless closing is confirmed", async ({ page, signIn }) => {
  await signIn("owner@example.com");
  await openTools(page);
  await page.getByRole("button", { name: "Share a tool" }).click();
  const d = dialog(page, "Share a tool");
  const ask = dialog(page, "Close without saving?");
  await d.getByRole("textbox", { name: "Name", exact: true }).fill("Draft");
  await page.keyboard.press("Escape");
  await expect(ask).toBeVisible();
  await ask.getByRole("button", { name: "Cancel" }).click();
  await expect(ask).toHaveCount(0);
  await expect(d.getByRole("textbox", { name: "Name", exact: true })).toHaveValue("Draft");
  await page.keyboard.press("Escape");
  await ask.getByRole("button", { name: "Close without saving" }).click();
  await expect(d).toHaveCount(0);
});

test("a refused tool keeps the modal open with an error", async ({ page, signIn }) => {
  await signIn("owner@example.com");
  const form = await fillInTool(page, { name: "Copy", link: "https://claude.com/claude-code", category: "Coding" });
  await form.getByRole("button", { name: "Share tool" }).click();
  await expect(form.getByRole("alert").first()).toBeVisible();
  await expect(form.getByRole("textbox", { name: "Name", exact: true })).toHaveValue("Copy");
  await expect(toast(page, "Copy is now shared.")).toHaveCount(0);
});

test("an owner shares, edits and deletes a tool", async ({ page, signIn }) => {
  await signIn("owner@example.com");
  const form = await fillInTool(page, { name: "E2E Tool", link: "https://example.com/e2e", category: "Coding" });
  await form.getByRole("button", { name: "Share tool" }).click();
  await expect(toast(page, "E2E Tool is now shared.")).toBeVisible();
  await expect(form).toHaveCount(0);
  await expect(page.getByRole("heading", { level: 1, name: "E2E Tool" })).toBeVisible();

  await page.getByRole("button", { name: "Edit", exact: true }).click();
  const d = dialog(page, "Edit E2E Tool");
  await expect(d.getByRole("textbox", { name: "Link", exact: true })).toHaveValue("https://example.com/e2e");
  await d.getByRole("textbox", { name: "Name", exact: true }).fill("E2E Renamed");
  await d.getByRole("button", { name: "Save changes" }).click();
  await expect(toast(page, "Changes saved.")).toBeVisible();
  await expect(d).toHaveCount(0);
  await expect(page.getByRole("heading", { level: 1, name: "E2E Renamed" })).toBeVisible();

  const ask = dialog(page, "Delete E2E Renamed?");
  await page.getByRole("button", { name: "Delete", exact: true }).click();
  await ask.getByRole("button", { name: "Cancel" }).click();
  await expect(page.getByRole("heading", { level: 1, name: "E2E Renamed" })).toBeVisible();
  await page.getByRole("button", { name: "Delete", exact: true }).click();
  await ask.getByRole("button", { name: "Delete tool" }).click();
  await expect(toast(page, "E2E Renamed deleted.")).toBeVisible();
  await expect(page).toHaveURL(/\/tools$/);
  await expect(toolNames(page)).toHaveCount(3);
});

test("an owner adds, renames and deletes a category", async ({ page, signIn }) => {
  await signIn("owner@example.com");
  await page.goto("/admin/categories");
  await page.getByLabel("New category").fill("Дизайн");
  await page.getByRole("button", { name: "Add", exact: true }).click();
  await expect(page.getByText("Use only Latin letters in the category name, such as Design.")).toBeVisible();
  await page.getByLabel("New category").fill("E2E Cat");
  await page.getByRole("button", { name: "Add", exact: true }).click();
  await expect(toast(page, "E2E Cat added.")).toBeVisible();
  await page.getByRole("button", { name: "Rename E2E Cat" }).click();
  const d = dialog(page, "Rename E2E Cat");
  await d.getByLabel("Name").fill("E2E Dog");
  await d.getByRole("button", { name: "Save" }).click();
  await expect(toast(page, "Category renamed.")).toBeVisible();
  await expect(d).toHaveCount(0);
  await page.getByRole("button", { name: "Delete E2E Dog" }).click();
  await dialog(page, "Delete E2E Dog?").getByRole("button", { name: "Delete category" }).click();
  await expect(toast(page, "E2E Dog deleted.")).toBeVisible();
  await expect(page.getByRole("button", { name: "Delete E2E Dog" })).toHaveCount(0);
});

test("only required fields are marked with an asterisk", async ({ page, signIn }) => {
  await signIn("owner@example.com");
  await openTools(page);
  await page.getByRole("button", { name: "Share a tool" }).click();
  const d = dialog(page, "Share a tool");
  await expect(d.locator("label, legend").filter({ hasText: "*" })).toHaveText(["Name *", "Link *", "Type *", "What it does *", "Categories (choose 1 to 5) *"]);
  await expect(d.locator(":required")).toHaveCount(4);
});
