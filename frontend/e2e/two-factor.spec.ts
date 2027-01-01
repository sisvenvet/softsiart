import { createHmac } from "node:crypto";
import type { Page } from "@playwright/test";
import { enterCode, enterPassword, expect, signOut, test, toast } from "./fixtures";

const EMAIL_CODE = "Code from your email";
const APP_CODE = "Code from Google Authenticator";

const currentStep = () => Math.floor(Date.now() / 30_000);

/** The code that an authenticator app shows during a 30-second step. */
function appCode(secret: string, step: number) {
  const bits = [...secret]
    .map((letter) => "ABCDEFGHIJKLMNOPQRSTUVWXYZ234567".indexOf(letter).toString(2).padStart(5, "0"))
    .join("");
  const key = Buffer.from(bits.match(/.{8}/g)!.map((byte) => parseInt(byte, 2)));
  const message = Buffer.alloc(8);
  message.writeBigUInt64BE(BigInt(step));
  const hash = createHmac("sha1", key).update(message).digest();
  const number = hash.readUInt32BE(hash[19] & 15) & 0x7fffffff;
  return String(number % 1_000_000).padStart(6, "0");
}

async function chooseMethod(page: Page, name: RegExp) {
  await page.getByRole("radio", { name }).check();
  await page.getByLabel("Your password", { exact: true }).fill("password");
  await page.getByRole("button", { name: "Continue" }).click();
}

async function confirm(page: Page, label: string, code: string) {
  await page.getByLabel(label).fill(code);
  await page.getByRole("button", { name: "Confirm" }).click();
}

async function register(page: Page, email: string) {
  await page.goto("/register");
  await page.getByLabel("Name").fill("New Person");
  await page.getByLabel("Email").fill(email);
  for (const field of await page.locator("input[autocomplete=new-password]").all()) await field.fill("password");
  await page.getByRole("button", { name: "Create account" }).click();
  await expect(page.getByRole("heading", { name: "Check your email" })).toBeVisible();
}

test("a wrong code is refused and a new one works", async ({ page, codeAfter }) => {
  const first = await codeAfter(() => enterPassword(page, "owner@example.com"));
  await enterCode(page, EMAIL_CODE, first === "000000" ? "111111" : "000000");
  await expect(page.getByText("This code is wrong or has expired.")).toBeVisible();
  await page.goto("/tools");
  await expect(page).toHaveURL(/login/);

  await codeAfter(() => enterPassword(page, "owner@example.com"));
  const second = await codeAfter(() => page.getByRole("button", { name: "Send a new code" }).click());
  await enterCode(page, EMAIL_CODE, second);
  await expect(page.getByRole("button", { name: "Sign out" })).toBeVisible();
});

test("registering takes a code", async ({ page, codeAfter }) => {
  const code = await codeAfter(() => register(page, "new@example.com"));
  await enterCode(page, EMAIL_CODE, code);
  await expect(page.getByRole("heading", { name: "Waiting for access" })).toBeVisible();
});

test("someone who left before entering the code can still sign in", async ({ page, codeAfter, signIn }) => {
  await codeAfter(() => register(page, "new@example.com"));
  await page.getByRole("button", { name: "Back" }).click();
  await expect(page).toHaveURL(/login/);
  await signIn("new@example.com");
});

test("a member confirms codes by email in the profile", async ({ page, codeAfter, signIn }) => {
  await signIn("qa@example.com");
  await page.goto("/profile");
  const code = await codeAfter(() => chooseMethod(page, /^Email/));
  await confirm(page, EMAIL_CODE, ` ${code} `);
  await expect(toast(page, "You now get sign-in codes with Email.")).toBeVisible();
});

test("a member switches to an authenticator app, with email as the backup", async ({ page, codeAfter, signIn }) => {
  await signIn("frontend@example.com");
  await page.goto("/profile");
  await expect(page.getByRole("radio")).toHaveCount(2);
  await chooseMethod(page, /^Google Authenticator/);
  const qrCode = page.getByAltText("QR code for your authenticator app");
  await expect(qrCode).toBeVisible();
  expect(await qrCode.evaluate((image: HTMLImageElement) => image.naturalWidth)).toBeGreaterThan(0);
  const secret = await page.locator("main code").innerText();

  await confirm(page, APP_CODE, appCode(secret, 1));
  await expect(page.getByText(/This code is wrong/)).toBeVisible();
  const step = currentStep();
  await confirm(page, APP_CODE, appCode(secret, step));
  await expect(toast(page, "You now get sign-in codes with Google Authenticator.")).toBeVisible();
  await signOut(page);

  await enterPassword(page, "frontend@example.com");
  await expect(page.getByRole("heading", { name: "Enter your code" })).toBeVisible();
  // Each code works once. The next one is accepted a little early, so the test doesn't have to wait for it.
  await enterCode(page, APP_CODE, appCode(secret, step + 1));
  await expect(page.getByRole("button", { name: "Sign out" })).toBeVisible();
  await signOut(page);

  await enterPassword(page, "frontend@example.com");
  const code = await codeAfter(() => page.getByRole("button", { name: /Get a code by email/ }).click());
  await enterCode(page, EMAIL_CODE, code);
  await expect(page.getByRole("button", { name: "Sign out" })).toBeVisible();
});

test("Telegram is connected by pressing Start (with simulated answers)", async ({ page, context, signIn }) => {
  await signIn("owner@example.com");
  const link = "https://t.me/toolbox_bot?start=abc";
  const reminder = "Open the link and press Start in Telegram first.";
  let pressedStart = false;
  await context.route(/api\/v1\/user\/two-factor/, async (route) => {
    const method = route.request().method();
    if (method === "GET") return route.fulfill({ json: { data: ["email", "app", "telegram"] } });
    if (method === "POST") return route.fulfill({ json: { data: { method: "telegram", telegram_url: link, qr_code: "data:image/svg+xml," } } });
    if (pressedStart) return route.fulfill({ json: { data: {} } });
    return route.fulfill({ status: 422, json: { message: reminder, errors: { code: [reminder] } } });
  });

  await page.goto("/profile");
  await expect(page.getByRole("radio")).toHaveCount(3);
  await expect(page.getByRole("radio", { name: /^Email/ })).toBeChecked();
  await chooseMethod(page, /^Telegram/);
  await expect(page.getByRole("link", { name: "Open our bot in Telegram" })).toHaveAttribute("href", link);
  await expect(page.getByText("/start abc", { exact: true })).toBeVisible();
  await page.getByRole("button", { name: "I pressed Start" }).click();
  await expect(page.getByText(reminder)).toBeVisible();
  pressedStart = true;
  await page.getByRole("button", { name: "I pressed Start" }).click();
  await expect(toast(page, "You now get sign-in codes with Telegram.")).toBeVisible();
});
