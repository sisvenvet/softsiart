import type { Page } from "@playwright/test";
import { expect, openTool, test, toast } from "./fixtures";

const roles = (page: Page) => page.getByRole("group", { name: /recommend this for/i });
const role = (page: Page, name: string) => roles(page).getByRole("checkbox", { name, exact: true });
const ticked = (page: Page) => roles(page).locator("input:checked");
const recommend = (page: Page) => page.getByRole("button", { name: "Recommend", exact: true });
const withdraw = (page: Page) => page.getByRole("button", { name: "Withdraw" });

test("approving a tool recommends it to nobody", async ({ page, signIn }) => {
  await signIn("owner@example.com");
  await page.goto("/admin?status=pending");
  await page.getByRole("link", { name: "Penpot" }).click();
  await page.getByRole("button", { name: "Approve Penpot" }).click();
  await expect(page.getByText("No recommendations yet")).toBeVisible();
  await expect(ticked(page)).toHaveCount(0);

  await recommend(page).click();
  await expect(page.getByRole("main").getByRole("alert")).toHaveText("Choose at least one role.");
});

test("no role is ticked for a member before they recommend", async ({ page, signIn }) => {
  await signIn("qa@example.com");
  await openTool(page, "Laravel Boost");
  await expect(role(page, "QA")).toBeVisible();
  await expect(ticked(page)).toHaveCount(0);
});

test("only saved roles stay ticked", async ({ page, signIn }) => {
  await signIn("owner@example.com");
  await openTool(page, "Laravel Boost");
  await role(page, "Data scientist").check();
  await recommend(page).click();
  await expect(toast(page, "You recommended Laravel Boost.")).toBeVisible();
  await expect(withdraw(page)).toBeVisible();

  await role(page, "Owner").check();
  await page.reload();
  await expect(withdraw(page)).toBeVisible();
  await expect(role(page, "Data scientist")).toBeChecked();
  await expect(ticked(page)).toHaveCount(1);

  await role(page, "Owner").check();
  await page.getByRole("link", { name: "All tools" }).click();
  await page.getByRole("link", { name: "Laravel Boost" }).click();
  await expect(withdraw(page)).toBeVisible();
  await expect(role(page, "Data scientist")).toBeChecked();
  await expect(ticked(page)).toHaveCount(1);
});
