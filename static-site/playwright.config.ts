import { defineConfig } from "@playwright/test";

const executablePath = process.env.PLAYWRIGHT_CHROMIUM_EXECUTABLE;
const port = 4321;
const baseURL = `http://127.0.0.1:${port}`;

export default defineConfig({
    testDir: "./tests",
    use: {
        baseURL,
        launchOptions: executablePath ? { executablePath } : {},
    },
    webServer: {
        command: `npm run preview -- --host 127.0.0.1 --port ${port} --ignore-lock`,
        url: baseURL,
    },
});
