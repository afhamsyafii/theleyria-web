import { spawnSync } from "node:child_process";
import process from "node:process";

const [command, ...args] = process.argv.slice(2);
if (command !== "build" && command !== "preview") {
    throw new Error("Use build or preview for the isolated fixture build");
}
const result = spawnSync(
    process.execPath,
    [
        "--env-file=astro-cli.env",
        "./node_modules/astro/bin/astro.mjs",
        command,
        ...args,
    ],
    {
        env: { ...process.env, THELEYRIA_FIXTURE_BUILD: "1" },
        stdio: "inherit",
    },
);
if (result.error) throw result.error;
process.exitCode = result.status ?? 1;
