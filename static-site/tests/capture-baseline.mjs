import assert from "node:assert/strict";
import { mkdir, writeFile } from "node:fs/promises";
import process from "node:process";
import { chromium } from "@playwright/test";

const directory = new URL("../../docs/evidence/phase-02/", import.meta.url);
const main = [
    ["/", "home"],
    ["/about", "about"],
    ["/experience", "experience"],
    ["/portfolio", "portfolio"],
    ["/stories", "stories"],
    ["/services", "services"],
    ["/packages", "packages"],
    ["/journal", "journal"],
    ["/faq", "faq"],
    ["/contact", "contact"],
];
const fixtures = [
    [
        "/portfolio/phase-02-fixture-portfolio",
        "portfolio--qa-linked-collection",
    ],
    ["/stories/phase-02-fixture-stories", "stories--navigation-story"],
    ["/services/phase-02-fixture-services", "services--navigation-service"],
    ["/packages/phase-02-fixture-packages", "packages--navigation-package"],
    ["/journal/phase-02-fixture-journal", "journal--navigation-article"],
    ["/privacy-policy", "privacy-policy"],
    ["/terms-and-conditions", "terms-and-conditions"],
    ["/cookie-policy", "cookie-policy"],
];
const cases = [
    ...main.map(([route, baseline]) => ({
        route,
        baseline,
        server: 4331,
        status: 200,
    })),
    {
        route: "/",
        baseline: "home",
        name: "home-fixture",
        server: 4334,
        status: 200,
    },
    ...fixtures.map(([route, baseline]) => ({
        route,
        baseline,
        server: 4334,
        status: 200,
    })),
    { route: "/phase-02-missing", baseline: "404", server: 4331, status: 404 },
];

await mkdir(directory, { recursive: true });
const executablePath = process.env.PLAYWRIGHT_CHROMIUM_EXECUTABLE;
const browser = await chromium.launch(executablePath ? { executablePath } : {});
const evidence = [];
try {
    for (const [size, width, height] of [
        ["desktop", 1440, 1000],
        ["tablet", 768, 1024],
        ["mobile", 375, 850],
    ]) {
        const page = await browser.newPage({
            viewport: { width, height },
            reducedMotion: "reduce",
        });
        for (const { route, baseline, name, server, status } of cases) {
            const response = await page.goto(
                `http://127.0.0.1:${server}${route}`,
            );
            assert.equal(response.status(), status, route);
            const images = await page.evaluate(async () => {
                await document.fonts.ready;
                return Promise.all(
                    Array.from(document.images, async (image) => {
                        image.loading = "eager";
                        await image.decode();
                        return image.naturalWidth;
                    }),
                );
            });
            assert.ok(
                images.every((width) => width > 0),
                route,
            );
            const overflow = await page.evaluate(
                () => document.documentElement.scrollWidth > innerWidth,
            );
            assert.equal(overflow, false, route);
            const file = `${name ?? baseline}-${size}.jpg`;
            await page.screenshot({
                path: new URL(file, directory).pathname,
                fullPage: true,
                quality: 70,
            });
            evidence.push({
                route,
                viewport: { width, height },
                status,
                fixture: server === 4334,
                images: images.length,
                overflow,
                file,
                legacy: `../phase-00/${baseline}-${size}.jpg`,
            });
        }
        await page.close();
    }
} finally {
    await browser.close();
}
await writeFile(
    new URL("manifest.json", directory),
    JSON.stringify(evidence, null, 2) + "\n",
);
