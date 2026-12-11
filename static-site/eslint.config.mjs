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
            "playwright-report/**",
            "test-results/**",
        ],
    },
    { files: ["**/*.mjs"], ...js.configs.recommended },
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
