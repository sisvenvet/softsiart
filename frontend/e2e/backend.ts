import { execFileSync, spawn } from "node:child_process";
import { copyFileSync, mkdtempSync, rmSync, writeFileSync } from "node:fs";
import { tmpdir } from "node:os";
import path from "node:path";

const LARAVEL = path.resolve(__dirname, "../..");

export type Backend = {
  url: string;
  /** Goes back to the demo data, so that no test depends on another. */
  reset: () => Promise<void>;
  /** Every sign-in code sent so far. */
  codes: () => string[];
  stop: () => void;
};

/** Starts Laravel with a temporary database. The real database, Redis and mail are never used. */
export async function startBackend(): Promise<Backend> {
  const folder = mkdtempSync(path.join(tmpdir(), "toolbox-e2e-"));
  const database = path.join(folder, "database.sqlite");
  const seeded = path.join(folder, "seeded.sqlite");
  const env = {
    ...process.env,
    APP_ENV: "local",
    // A cached configuration would ignore everything below, so point to one that doesn't exist.
    APP_CONFIG_CACHE: path.join(folder, "config.php"),
    BCRYPT_ROUNDS: "4",
    CACHE_STORE: "database",
    DB_CONNECTION: "sqlite",
    DB_DATABASE: database,
    DB_URL: "",
    FRONTEND_URL: "http://localhost:3000",
    LOG_CHANNEL: "stderr",
    LOG_LEVEL: "debug",
    MAIL_MAILER: "log",
    QUEUE_CONNECTION: "sync",
    SANCTUM_STATEFUL_DOMAINS: "localhost:3000",
    SESSION_DRIVER: "database",
    TELEGRAM_BOT_TOKEN: "",
    TELEGRAM_BOT_USERNAME: "",
  };

  writeFileSync(database, "");
  execFileSync("php", ["artisan", "migrate", "--seed", "--force", "--no-interaction"], { cwd: LARAVEL, env });
  copyFileSync(database, seeded);

  const router = path.join(LARAVEL, "vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php");
  // Port 0 lets the system choose a free one.
  const server = spawn("php", ["-S", "127.0.0.1:0", router], {
    cwd: path.join(LARAVEL, "public"),
    env,
    stdio: ["ignore", "pipe", "pipe"],
  });
  let output = "";
  const url = await new Promise<string>((resolve, reject) => {
    const read = (chunk: Buffer) => {
      output += chunk.toString();
      const started = output.match(/\((http:\/\/127\.0\.0\.1:\d+)\) started/);
      if (started) resolve(started[1]);
    };
    server.stdout.on("data", read);
    server.stderr.on("data", read);
    server.on("error", reject);
    server.on("exit", () => reject(new Error(`Laravel did not start:\n${output}`)));
  });

  return {
    url,
    async reset() {
      // The server answers one request at a time, so this also waits for what the last test left running.
      await fetch(`${url}/up`);
      copyFileSync(seeded, database);
    },
    codes: () => [...output.matchAll(/\*\*(\d{6})\*\*/g)].map((match) => match[1]),
    stop() {
      server.kill();
      rmSync(folder, { recursive: true, force: true });
    },
  };
}
