import { mkdir, rm, readFile } from "node:fs/promises";
import { spawnSync } from "node:child_process";
import { fileURLToPath } from "node:url";
import { join } from "node:path";
import { isDeepStrictEqual } from "node:util";
import process from "node:process";
import {
    createManifest,
    provenanceFile,
    readDeploymentCatalogue,
    requireManifestMatch,
    verifyOutput,
} from "../src/deployment/artifact.mjs";
import { verifyTrustedRelease } from "../src/deployment/release.mjs";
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
    return site;
}

async function checkArtifact(canonicalOrigin) {
    const catalogue = await readDeploymentCatalogue(
        join(root, "src/data/public-content.json"),
        "public",
    );
    const provenance = JSON.parse(
        await readFile(join(root, provenanceFile), "utf8"),
    );
    const { files, metrics } = await verifyOutput(
        ordinary,
        catalogue,
        mode,
        process.env.THELEYRIA_ASSET_HEADROOM_PERCENT === undefined
            ? undefined
            : Number(process.env.THELEYRIA_ASSET_HEADROOM_PERCENT),
        canonicalOrigin,
    );
    const current = await createManifest(ordinary, root, files, mode);
    requireManifestMatch(current, provenance, "the local build manifest");
    const expected = process.env.THELEYRIA_EXPECTED_MANIFEST;
    if (expected && command !== "verify-release" && command !== "deploy") {
        requireManifestMatch(
            current,
            JSON.parse(await readFile(expected, "utf8")),
            "the independently supplied expected manifest",
        );
    }
    for (const warning of metrics.warnings) console.warn(warning);
    if (command === "check")
        console.log(
            JSON.stringify(
                { ...current, ...metrics, files: metrics.files },
                null,
                2,
            ),
        );
    return current;
}

try {
    const site = await assertMode();
    if (command === "build") {
        await rm(join(root, provenanceFile), { force: true });
        await rm(ordinary, { recursive: true, force: true });
        run([
            "--env-file=astro-cli.env",
            "./node_modules/astro/bin/astro.mjs",
            "build",
        ]);
        if (!process.exitCode) await checkArtifact(site.canonicalOrigin);
    } else {
        if (
            ![
                "check",
                "preview",
                "dry-run",
                "verify-release",
                "deploy",
            ].includes(command)
        )
            throw new Error("Unknown Cloudflare operation.");
        const manifest = await checkArtifact(site.canonicalOrigin);
        if (command === "verify-release" || command === "deploy") {
            await verifyTrustedRelease({
                manifest,
                runId: process.env.THELEYRIA_RELEASE_RUN_ID,
                workersBranch: process.env.WORKERS_CI_BRANCH,
                deploy: command === "deploy",
            });
            console.log(
                `Verified GitHub Actions evidence for ${manifest.source.commit}: ${manifest.sha256}`,
            );
        }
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
