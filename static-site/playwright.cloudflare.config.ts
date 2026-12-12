import { defineConfig } from "@playwright/test";

const ordinary = "http://127.0.0.1:8787";
const fixture = "http://127.0.0.1:8788";

export default defineConfig({
    testDir: "./tests/cloudflare",
    use: {
        baseURL: ordinary,
        launchOptions: {
            executablePath: process.env.PLAYWRIGHT_CHROMIUM_EXECUTABLE,
        },
    },
    webServer: [
        { command: "npm run cf:preview", url: ordinary },
        { command: "node tests/cloudflare-fixture.mjs", url: fixture },
    ],
});
