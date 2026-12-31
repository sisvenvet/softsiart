import { dialog, expect, openTool, openTools, test, toast } from "./fixtures";

test("a toast can be dismissed and otherwise disappears by itself", async ({ page, signIn }) => {
  await signIn("owner@example.com");
  await openTool(page, "Laravel Boost");
  await page.getByRole("checkbox", { name: "QA", exact: true }).check();
  await page.getByRole("button", { name: "Recommend", exact: true }).click();
  const first = toast(page, "You recommended Laravel Boost.");
  await expect(first).toBeVisible();
  await page.getByRole("button", { name: "Dismiss" }).click();
  await expect(first).toHaveCount(0, { timeout: 1000 });
  await page.getByRole("button", { name: "Update", exact: true }).click();
  const second = toast(page, "Recommendation updated.");
  await expect(second).toBeVisible();
  await page.waitForTimeout(3500);
  await expect(second).toBeVisible();
  await expect(second).toHaveCount(0, { timeout: 4000 });
  await page.getByRole("button", { name: "Withdraw" }).click();
  await expect(toast(page, "Recommendation withdrawn.")).toBeVisible();
});

test("a toast over an open modal can be dismissed with the mouse", async ({ page, signIn }) => {
  await signIn("owner@example.com");
  await openTools(page);
  await page.getByRole("button", { name: "Share a tool" }).click();
  const form = dialog(page, "Share a tool");
  await form.getByLabel("Add a new category (optional)").fill("Inline Cat");
  await form.getByRole("button", { name: "Add", exact: true }).click();
  await expect(form.getByRole("checkbox", { name: "Inline Cat" })).toBeChecked();
  const message = page.locator(".toast", { hasText: "Inline Cat added." });
  await message.getByRole("button", { name: "Dismiss" }).click();
  await expect(message).toHaveCount(0, { timeout: 1000 });
});

test("saving the profile shows a toast", async ({ page, signIn }) => {
  await signIn("qa@example.com");
  await page.goto("/profile");
  await page.getByRole("button", { name: /^Save/ }).first().click();
  await expect(toast(page, "Profile saved.")).toBeVisible();
});
