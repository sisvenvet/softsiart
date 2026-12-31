import { dialog, expect, openTools, test, toolNames } from "./fixtures";

test("the category filter survives a reload and can be cleared", async ({ page, signIn }) => {
  await signIn("owner@example.com");
  await openTools(page);
  await expect(toolNames(page)).toHaveCount(3);
  await page.getByLabel("Category", { exact: true }).selectOption("testing");
  await expect(page).toHaveURL(/category=testing/);
  await expect(toolNames(page)).toHaveText(["Playwright MCP"]);
  await page.reload();
  await expect(page.getByLabel("Category", { exact: true })).toHaveValue("testing");
  await expect(toolNames(page)).toHaveText(["Playwright MCP"]);
  await page.getByRole("link", { name: "Clear filters" }).click();
  await expect(toolNames(page)).toHaveCount(3);
});

test("the role filter shows tools for that role", async ({ page, signIn }) => {
  await signIn("owner@example.com");
  await openTools(page);
  await page.getByLabel("For role").selectOption("backend");
  await expect(toolNames(page)).toHaveCount(2);
  await expect(toolNames(page).filter({ hasText: "Playwright MCP" })).toHaveCount(0);
});

test("the recommendation filter shows tools recommended for a role", async ({ page, signIn }) => {
  await signIn("owner@example.com");
  await openTools(page);
  await page.getByLabel("Recommended for").selectOption("qa");
  await expect(toolNames(page)).toHaveText(["Playwright MCP"]);
});

test("two quick choices both count", async ({ page, signIn }) => {
  await signIn("owner@example.com");
  await openTools(page);
  await page.evaluate(() => {
    for (const [id, value] of [["type", "application"], ["category", "coding"], ["sort", "name"]]) {
      const select = document.getElementById(`filter-${id}`) as HTMLSelectElement;
      select.value = value;
      select.dispatchEvent(new Event("change", { bubbles: true }));
    }
  });
  await expect(page).toHaveURL(/type=application&category=coding&sort=name/);
  await expect(toolNames(page)).toHaveText(["Claude Code"]);
});

test("tools can be sorted and filtered by type", async ({ page, signIn }) => {
  await signIn("owner@example.com");
  await openTools(page);
  await page.getByLabel("Sort by").selectOption("name");
  await expect(toolNames(page)).toHaveText(["Claude Code", "Laravel Boost", "Playwright MCP"]);
  await page.getByLabel("Type", { exact: true }).selectOption("library");
  await expect(toolNames(page)).toHaveText(["Laravel Boost"]);
});

test("on a phone, filters open from a button and the modal fills the screen", async ({ page, signIn }) => {
  await signIn("owner@example.com");
  await page.setViewportSize({ width: 390, height: 844 });
  await openTools(page);
  await expect(page.getByLabel("Category", { exact: true })).toBeHidden();
  await page.getByRole("button", { name: "Filter and sort" }).click();
  await page.getByLabel("Category", { exact: true }).selectOption("testing");
  await expect(toolNames(page)).toHaveText(["Playwright MCP"]);
  await page.getByRole("button", { name: "Share a tool" }).click();
  expect(await dialog(page, "Share a tool").boundingBox()).toMatchObject({ width: 390, height: 844 });
});
