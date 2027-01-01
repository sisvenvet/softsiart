import { dialog, expect, fillInTool, signOut, test, toast } from "./fixtures";

test("an owner reviews a member's tool, and the activity log shows both", async ({ page, signIn }) => {
  await signIn("backend@example.com");
  const form = await fillInTool(page, { name: "Waiting Tool", link: "https://example.com/waiting", category: "Research" });
  await form.getByRole("button", { name: "Share tool" }).click();
  await expect(toast(page, "Waiting Tool was sent to an owner for approval.")).toBeVisible();
  await expect(page.getByText("Colleagues will see this tool once an owner approves it.")).toBeVisible();
  await expect(page.getByRole("button", { name: /Approve/ })).toHaveCount(0);
  await signOut(page);
  await signIn("owner@example.com");
  await page.goto("/admin");
  await page.getByLabel("Status").selectOption("pending");
  await page.getByLabel("Category").selectOption("research");
  const rows = page.locator("main li");
  await expect(rows).toHaveCount(1);
  await expect(rows).toContainText("Waiting Tool");
  await page.getByRole("button", { name: "Approve Waiting Tool" }).click();
  await expect(toast(page, "Waiting Tool approved.")).toBeVisible();
  await expect(page.getByText("No tools match.")).toBeVisible();
  await page.goto("/admin");
  await page.getByLabel("For role").selectOption("designer");
  await expect(rows).toHaveCount(1);
  await expect(rows).toContainText("Penpot");
  await page.getByRole("button", { name: "Reject Penpot" }).click();
  await expect(toast(page, "Penpot rejected.")).toBeVisible();
  await page.goto("/admin");
  await expect(rows).toHaveCount(5);
  await page.getByRole("navigation", { name: "Admin" }).getByRole("link", { name: "Activity" }).click();
  await expect(page.getByText("Demo Owner approved the tool Waiting Tool")).toBeVisible();
  await expect(page.getByText("Demo Backend added the tool Waiting Tool")).toBeVisible();
  await page.setViewportSize({ width: 390, height: 844 });
  await page.goto("/admin");
  await expect(rows).toHaveCount(5);
  expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBeLessThanOrEqual(390);
});

test("members can't open the admin panel", async ({ page, signIn }) => {
  await signIn("qa@example.com");
  await expect(page.getByRole("link", { name: "Admin", exact: true })).toHaveCount(0);
  await page.goto("/admin");
  await expect(page.getByText("Only owners can open this page.")).toBeVisible();
});

test("an owner changes other people's roles but not their own", async ({ page, signIn }) => {
  await signIn("owner@example.com");
  await page.goto("/admin/users");
  await expect(page.getByLabel("Role of Demo Owner")).toBeDisabled();
  const select = page.getByLabel("Role of Demo Designer");
  await select.selectOption("qa");
  await expect(toast(page, "Demo Designer is now QA.")).toBeVisible();
  await page.reload();
  await expect(select).toHaveValue("qa");
  await select.selectOption("");
  await expect(toast(page, "Demo Designer no longer has access.")).toBeVisible();
});

test("an owner sees who deleted their account", async ({ page, signIn }) => {
  await signIn("designer@example.com");
  await page.goto("/profile");
  await page.getByLabel("Enter your password to confirm").fill("password");
  await page.getByRole("button", { name: "Delete account" }).click();
  await dialog(page, "Delete your account?").getByRole("button", { name: "Delete account" }).click();
  await expect(page).toHaveURL(/login/);

  await signIn("owner@example.com");
  await page.goto("/admin/users");
  await expect(page.getByRole("heading", { name: "Deleted accounts (1)" })).toBeVisible();
  await expect(page.getByText("Demo Designer", { exact: true })).toHaveCount(1);
  await expect(page.getByText(/^Designer, deleted on/)).toBeVisible();
  await expect(page.getByText("designer@example.com", { exact: true })).toBeVisible();
  await page.goto("/admin/activity");
  await expect(page.getByText("Demo Designer deleted their account (Designer)")).toBeVisible();
});

test("only an owner changes an email, and the person signs in with the new one", async ({ page, signIn }) => {
  await signIn("qa@example.com");
  await page.goto("/profile");
  await expect(page.getByText("Only an owner can change it.")).toBeVisible();
  await expect(page.getByLabel("Email", { exact: true })).toHaveCount(0);
  await signOut(page);

  await signIn("owner@example.com");
  await page.goto("/admin/users");
  await page.getByRole("button", { name: "Change email of Demo QA" }).click();
  const form = dialog(page, "Change email of Demo QA");
  await form.getByLabel("New email").fill("tester@example.com");
  await form.locator("#owner_password").fill("wrong");
  await form.getByRole("button", { name: "Change email" }).click();
  await expect(form.getByRole("alert")).toBeVisible();
  await form.locator("#owner_password").fill("password");
  await form.getByRole("button", { name: "Change email" }).click();
  await expect(toast(page, "Email of Demo QA changed.")).toBeVisible();
  await expect(page.getByText("tester@example.com", { exact: true })).toBeVisible();
  await page.goto("/admin/activity");
  await expect(
    page.getByText("Demo Owner changed the email of Demo QA from qa@example.com to tester@example.com"),
  ).toBeVisible();
  await signOut(page);

  await signIn("tester@example.com");
});
