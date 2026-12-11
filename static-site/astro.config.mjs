import process from "node:process";
import tailwindcss from "@tailwindcss/vite";
import { defineConfig } from "astro/config";

const fixtures = process.env.THELEYRIA_FIXTURE_BUILD === "1";

export default defineConfig({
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
