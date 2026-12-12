import { mkdirSync } from "node:fs";
import { spawnSync } from "node:child_process";
import { resolve } from "node:path";
import process from "node:process";

const configHome = resolve(".wrangler/fixture-config");
mkdirSync(configHome, { recursive: true });
const result = spawnSync(
    process.execPath,
    [
        "./node_modules/wrangler/bin/wrangler.js",
        "dev",
        "--local",
        "--ip",
        "127.0.0.1",
        "--port",
        "8788",
        "--assets",
        ".fixture-dist",
    ],
    {
        stdio: "inherit",
        env: {
            ...process.env,
            WRANGLER_SEND_METRICS: "false",
            XDG_CONFIG_HOME: configHome,
        },
    },
);
if (result.error) throw result.error;
process.exitCode = result.status ?? 1;
