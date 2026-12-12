import { createHash } from "node:crypto";
import { readFile, writeFile } from "node:fs/promises";
import { join } from "node:path";
import process from "node:process";

const [directory, exitStatus] = process.argv.slice(2);
const names = [
    "npm-audit.json",
    "npm-audit.stderr.txt",
    "npm-audit.exit.txt",
    "npm-dependencies.json",
];
const inputs = await Promise.all(
    names.map(async (name) => [
        name,
        createHash("sha256")
            .update(await readFile(join(directory, name)))
            .digest("hex"),
    ]),
);
const lockfileSha256 = createHash("sha256")
    .update(await readFile("package-lock.json"))
    .digest("hex");

await writeFile(
    join(directory, "audit-evidence.json"),
    JSON.stringify(
        {
            schemaVersion: 1,
            repository: process.env.GITHUB_REPOSITORY,
            commit: process.env.GITHUB_SHA,
            runId: process.env.GITHUB_RUN_ID,
            attempt: Number(process.env.GITHUB_RUN_ATTEMPT),
            node: process.versions.node,
            npm: process.env.THELEYRIA_AUDIT_NPM,
            exitStatus: Number(exitStatus),
            lockfileSha256,
            files: Object.fromEntries(inputs),
        },
        null,
        2,
    ) + "\n",
);
