import js from "@eslint/js";
import astro from "eslint-plugin-astro";
import globals from "globals";
import tseslint from "typescript-eslint";

export default [
    {
        ignores: [
            ".astro/**",
            "dist/**",
            ".fixture-dist/**",
            ".wrangler/**",
            ".wrangler-dry-run/**",
            "playwright-report/**",
            "test-results/**",
        ],
    },
    { files: ["**/*.mjs"], ...js.configs.recommended },
    {
        files: ["scripts/cloudflare.mjs", "src/deployment/*.mjs"],
        languageOptions: { globals: globals.node },
    },
    ...tseslint.configs.recommended.map((config) => ({
        ...config,
        files: ["**/*.ts"],
    })),
    ...astro.configs["flat/recommended"],
    {
        files: ["**/*.astro"],
        languageOptions: { parserOptions: { parser: tseslint.parser } },
    },
    {
        files: [
            "src/scripts/**/*.ts",
            "tests/**/*.ts",
            "tests/capture-baseline.mjs",
        ],
        languageOptions: { globals: globals.browser },
    },
];
