import { fileURLToPath, URL } from "node:url";
import {
    projectInputs,
    validateContentFiles,
} from "./src/content-model/files.ts";
import process from "node:process";
import { readFileSync } from "node:fs";
import { validateSettings } from "./src/content-model/settings.ts";
import { indexingMode } from "./src/utils/indexing.ts";
import {
    readDeploymentCatalogue,
    writeDeploymentControls,
} from "./src/deployment/artifact.mjs";
import tailwindcss from "@tailwindcss/vite";
import { defineConfig } from "astro/config";

const fixtures = process.env.THELEYRIA_FIXTURE_BUILD === "1";

const siteSettings = validateSettings(
    JSON.parse(
        readFileSync(new URL("./src/data/site.json", import.meta.url), "utf8"),
    ),
);
const indexing = indexingMode(
    process.env.THELEYRIA_INDEXING,
    fixtures,
    siteSettings,
    process.env.WORKERS_CI_BRANCH,
);

const root = fileURLToPath(new URL(".", import.meta.url));
const inputs = projectInputs(root, fixtures ? "fixture" : "public");
const validation = {
    name: "theleyria-public-content-validation",
    hooks: {
        "astro:build:start": async () => {
            await validateContentFiles(inputs);
        },
        "astro:build:done": async ({ dir }) => {
            await writeDeploymentControls({
                directory: fileURLToPath(dir),
                root,
                catalogue: await readDeploymentCatalogue(
                    inputs.catalogue,
                    inputs.mode,
                ),
                mode: indexing,
                canonicalOrigin: siteSettings.canonicalOrigin,
            });
        },
        "astro:server:setup": async () => {
            await validateContentFiles(inputs);
        },
    },
};

export default defineConfig({
    integrations: [validation],
    output: "static",
    outDir: fixtures ? "./.fixture-dist/" : "./dist/",
    cacheDir: fixtures
        ? "./node_modules/.astro-fixtures/"
        : "./node_modules/.astro/",
    trailingSlash: "never",
    security: {
        csp: {
            directives: [
                "default-src 'none'",
                "base-uri 'none'",
                "img-src 'self'",
                "font-src 'self'",
                "connect-src 'self'",
                "form-action 'self'",
            ],
        },
    },
    vite: {
        plugins: [tailwindcss()],
        define: {
            __THELEYRIA_FIXTURE_BUILD__: JSON.stringify(fixtures),
            __THELEYRIA_INDEXING_MODE__: JSON.stringify(indexing),
        },
    },
});
