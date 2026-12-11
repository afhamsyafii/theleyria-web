import { fileURLToPath, URL } from "node:url";
import {
    projectInputs,
    validateContentFiles,
} from "./src/content-model/files.ts";
import process from "node:process";
import tailwindcss from "@tailwindcss/vite";
import { defineConfig } from "astro/config";

const fixtures = process.env.THELEYRIA_FIXTURE_BUILD === "1";

const inputs = projectInputs(
    fileURLToPath(new URL(".", import.meta.url)),
    fixtures ? "fixture" : "public",
);
const validation = {
    name: "theleyria-public-content-validation",
    hooks: {
        "astro:build:start": async () => {
            await validateContentFiles(inputs);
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
    vite: {
        plugins: [tailwindcss()],
        define: { __THELEYRIA_FIXTURE_BUILD__: JSON.stringify(fixtures) },
    },
});
