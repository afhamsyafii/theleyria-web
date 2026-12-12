import { defineConfig } from "@playwright/test";

const executablePath = process.env.PLAYWRIGHT_CHROMIUM_EXECUTABLE;
const port = 4321;
const baseURL = `http://127.0.0.1:${port}`;

export default defineConfig({
    testDir: "./tests",
    testIgnore: "**/cloudflare/**",
    use: {
        baseURL,
        launchOptions: executablePath ? { executablePath } : {},
    },
    webServer: [
        {
            command: `npm run preview -- --host 127.0.0.1 --port ${port} --ignore-lock`,
            url: baseURL,
        },
        {
            command:
                "npm run preview:fixtures -- --host 127.0.0.1 --port 4324 --ignore-lock",
            url: "http://127.0.0.1:4324/",
        },
    ],
});
