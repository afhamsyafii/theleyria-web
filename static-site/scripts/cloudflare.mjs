import { mkdir, rm, readFile } from "node:fs/promises";
import { spawnSync } from "node:child_process";
import { fileURLToPath } from "node:url";
import { join } from "node:path";
import { isDeepStrictEqual } from "node:util";
import process from "node:process";
import {
    hashArtifact,
    provenanceFile,
    readDeploymentCatalogue,
    sourceVersion,
    verifyOutput,
} from "../src/deployment/artifact.mjs";
import { validateSettings } from "../src/content-model/settings.ts";
import { indexingMode } from "../src/utils/indexing.ts";

const root = fileURLToPath(new URL("..", import.meta.url));
const ordinary = join(root, "dist");
const [command, mode = "preview", extra] = process.argv.slice(2);
const expectedConfig = {
    name: "theleyria",
    compatibility_date: "2026-12-11",
    preview_urls: false,
    assets: {
        directory: "./dist",
        html_handling: "drop-trailing-slash",
        not_found_handling: "404-page",
    },
};

function run(args, env = {}) {
    const result = spawnSync(process.execPath, args, {
        cwd: root,
        stdio: "inherit",
        env: { ...process.env, ...env },
    });
    if (result.error) throw result.error;
    process.exitCode = result.status ?? 1;
}

async function assertMode() {
    if (extra || !["preview", "production"].includes(mode))
        throw new Error(
            "Specify preview or production as the expected build mode.",
        );
    const site = validateSettings(
        JSON.parse(await readFile(join(root, "src/data/site.json"), "utf8")),
    );
    const actual = indexingMode(
        process.env.THELEYRIA_INDEXING,
        process.env.THELEYRIA_FIXTURE_BUILD === "1",
        site,
        process.env.WORKERS_CI_BRANCH,
    );
    if (actual !== mode)
        throw new Error(
            `Expected ${mode} deployment mode, received ${actual}. Check the indexing and fixture build settings.`,
        );
    const wrangler = JSON.parse(
        await readFile(join(root, "wrangler.jsonc"), "utf8"),
    );
    if (!isDeepStrictEqual(wrangler, expectedConfig))
        throw new Error(
            "Wrangler settings differ from the reviewed asset-only configuration.",
        );
}

async function checkArtifact() {
    const catalogue = await readDeploymentCatalogue(
        join(root, "src/data/public-content.json"),
        "public",
    );
    const provenance = JSON.parse(
        await readFile(join(root, provenanceFile), "utf8"),
    );
    const source = sourceVersion(root);
    if (provenance.mode !== mode || provenance.source?.commit !== source.commit)
        throw new Error(
            "Artifact mode or source commit changed. Run npm run build:deployment again.",
        );
    if (
        command === "deploy" &&
        (!source.commit ||
            source.dirty === true ||
            provenance.source.dirty === true)
    )
        throw new Error(
            "Remote deployment requires an artifact built from a clean, identifiable commit.",
        );
    const { files, metrics } = await verifyOutput(
        ordinary,
        catalogue,
        mode,
        process.env.THELEYRIA_ASSET_HEADROOM_PERCENT === undefined
            ? undefined
            : Number(process.env.THELEYRIA_ASSET_HEADROOM_PERCENT),
    );
    if ((await hashArtifact(ordinary, files)) !== provenance.sha256)
        throw new Error(
            "Artifact contents changed after the build. Rebuild the artifact before use.",
        );
    for (const warning of metrics.warnings) console.warn(warning);
    if (command === "check")
        console.log(JSON.stringify({ ...provenance, ...metrics }, null, 2));
}

try {
    await assertMode();
    if (command === "build") {
        await rm(join(root, provenanceFile), { force: true });
        await rm(ordinary, { recursive: true, force: true });
        run([
            "--env-file=astro-cli.env",
            "./node_modules/astro/bin/astro.mjs",
            "build",
        ]);
        if (!process.exitCode) await checkArtifact();
    } else {
        if (!["check", "preview", "dry-run", "deploy"].includes(command))
            throw new Error("Unknown Cloudflare operation.");
        await checkArtifact();
        const args = {
            preview: ["dev", "--local", "--ip", "127.0.0.1", "--port", "8787"],
            "dry-run": ["deploy", "--dry-run", "--outdir", ".wrangler-dry-run"],
            deploy: ["deploy"],
        }[command];
        if (args) {
            const configHome = join(root, ".wrangler/config");
            if (command !== "deploy")
                await mkdir(configHome, { recursive: true });
            run(["./node_modules/wrangler/bin/wrangler.js", ...args], {
                WRANGLER_SEND_METRICS: "false",
                ...(command !== "deploy"
                    ? { XDG_CONFIG_HOME: configHome }
                    : {}),
            });
        }
    }
} catch (error) {
    console.error(error instanceof Error ? error.message : String(error));
    process.exitCode = 1;
}
