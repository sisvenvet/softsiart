import { dialog, expect, openTool, openTools, signOut, test, toast, toolNames } from "./fixtures";

test("a member rates a tool, changes the rating and removes it", async ({ page, signIn }) => {
  await signIn("qa@example.com");
  await openTool(page, "Playwright MCP");
  await expect(page.getByText("No ratings yet")).toBeVisible();

  await page.getByRole("button", { name: "2 out of 5" }).click();
  await expect(toast(page, "You rated Playwright MCP 2 out of 5.")).toBeVisible();
  await page.getByRole("button", { name: "5 out of 5" }).click();
  await expect(page.getByText("Your rating: 5 out of 5")).toBeVisible();
  await expect(page.getByText("Rated 5.0 out of 5, 1 rating")).toBeAttached();

  await page.reload();
  await expect(page.getByRole("button", { name: "5 out of 5" })).toHaveAttribute("aria-pressed", "true");
  await page.getByRole("button", { name: "Remove rating" }).click();
  await expect(page.getByText("No ratings yet")).toBeVisible();
});

test("tools can be sorted by rating", async ({ page, signIn }) => {
  await signIn("qa@example.com");
  await openTools(page);
  await page.getByLabel("Sort by").selectOption("rating");
  await expect(toolNames(page)).toHaveText(["Claude Code", "Laravel Boost", "Playwright MCP"]);
});

test("members delete their own comments and owners delete any", async ({ page, signIn }) => {
  await signIn("qa@example.com");
  await openTool(page, "Claude Code");
  await expect(page.getByRole("heading", { name: "Comments (1)" })).toBeVisible();
  await expect(page.getByRole("button", { name: /Delete comment/ })).toHaveCount(0);

  await page.getByLabel("Add a comment").fill("First line\n<b>Second</b> line");
  await page.getByRole("button", { name: "Comment", exact: true }).click();
  await expect(toast(page, "Comment added.")).toBeVisible();
  await expect(page.getByText("<b>Second</b> line")).toBeVisible();
  await expect(page.getByLabel("Add a comment")).toHaveValue("");

  await page.getByRole("button", { name: "Delete comment by Demo QA" }).click();
  await dialog(page, "Delete this comment?").getByRole("button", { name: "Delete comment" }).click();
  await expect(page.getByRole("heading", { name: "Comments (1)" })).toBeVisible();
  await signOut(page);

  await signIn("owner@example.com");
  await openTool(page, "Claude Code");
  await page.getByRole("button", { name: "Delete comment by Demo Frontend" }).click();
  await dialog(page, "Delete this comment?").getByRole("button", { name: "Delete comment" }).click();
  await expect(page.getByText("No comments yet.")).toBeVisible();
});
