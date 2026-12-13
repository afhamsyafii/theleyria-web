import { expect, test, type Page } from "@playwright/test";
import { execFile } from "node:child_process";
import {
    cp,
    mkdtemp,
    readdir,
    readFile,
    rm,
    symlink,
    writeFile,
} from "node:fs/promises";
import { join, resolve } from "node:path";
import { tmpdir } from "node:os";
import { promisify } from "node:util";

const fixture = "http://127.0.0.1:4324";
const exampleOrigin = "https://release-candidate.example.com";
const run = promisify(execFile);

async function htmlPaths(directory: string) {
    return (await readdir(directory, { recursive: true, withFileTypes: true }))
        .filter((entry) => entry.isFile() && entry.name.endsWith(".html"))
        .map((entry) =>
            join(entry.parentPath, entry.name).slice(directory.length + 1),
        )
        .map((file) =>
            file === "index.html"
                ? "/"
                : `/${file.replace(/(?:\/index)?\.html$/, "")}`,
        );
}

test("ordinary and fixture indexing safeguards apply to every generated document", async ({
    page,
    request,
}) => {
    for (const [directory, origin] of [
        ["dist", ""],
        [".fixture-dist", fixture],
    ]) {
        for (const path of await htmlPaths(directory)) {
            await page.goto(origin + path);
            await expect(page.locator('meta[name="robots"]')).toHaveAttribute(
                "content",
                "noindex, nofollow",
            );
            await expect(
                page.locator(
                    'link[rel="canonical"], meta[property="og:url"], script[type="application/ld+json"]',
                ),
            ).toHaveCount(0);
        }
        const robots = await request.get(origin + "/robots.txt");
        expect(await robots.text()).toBe("User-agent: *\nDisallow: /\n");
        expect((await request.get(origin + "/sitemap.xml")).status()).toBe(404);
    }
});

test("ordinary HTML has unique SEO metadata and valid internal links and fragments", async ({
    page,
    baseURL,
}) => {
    const pages = new Map<string, { ids: string[]; links: string[] }>();
    const titles = new Set<string>();
    const descriptions = new Set<string>();
    for (const path of await htmlPaths("dist")) {
        await page.goto(path);
        const data = await page.evaluate(() => ({
            ids: Array.from(
                document.querySelectorAll("[id]"),
                (item) => item.id,
            ),
            links: Array.from(
                document.querySelectorAll<HTMLAnchorElement>("a[href]"),
                (item) => item.href,
            ),
            title: document.title,
            description: document.querySelector<HTMLMetaElement>(
                'meta[name="description"]',
            )?.content,
            openGraphTitle: document.querySelector<HTMLMetaElement>(
                'meta[property="og:title"]',
            )?.content,
            headings: document.querySelectorAll("main h1").length,
            language: document.documentElement.lang,
        }));
        expect(data.title, path).toBe(data.openGraphTitle);
        expect(data.title.match(/TheLeyria/g), path).toHaveLength(1);
        expect(data.headings, path).toBe(1);
        expect(data.language, path).toBe("en");
        expect(data.description, path).toBeTruthy();
        expect(titles.has(data.title), data.title).toBe(false);
        expect(descriptions.has(data.description!), data.description!).toBe(
            false,
        );
        titles.add(data.title);
        descriptions.add(data.description!);
        pages.set(path, { ids: data.ids, links: data.links });
    }
    for (const [route, data] of pages) {
        for (const link of new Set(data.links)) {
            const url = new URL(link);
            if (url.origin !== baseURL) continue;
            const target = url.pathname.replace(/\/$/, "") || "/";
            const destination = pages.get(target);
            expect(destination, `${route} → ${link}`).toBeTruthy();
            if (url.hash)
                expect(destination?.ids, `${route} → ${link}`).toContain(
                    decodeURIComponent(url.hash.slice(1)),
                );
        }
    }
});

async function readSeo(page: Page, html: string) {
    return page.evaluate((markup) => {
        const parsed = new DOMParser().parseFromString(markup, "text/html");
        const canonical = parsed
            .querySelector("link[rel=canonical]")
            ?.getAttribute("href");
        const robots = parsed
            .querySelector('meta[name="robots"]')
            ?.getAttribute("content");
        const json = parsed.querySelector(
            'script[type="application/ld+json"]',
        )?.textContent;
        return {
            canonical,
            robots,
            graph: json ? JSON.parse(json)["@graph"] : [],
        };
    }, html);
}

test("isolated release candidate emits eligible canonicals, sitemap, robots and accurate JSON-LD", async ({
    page,
}) => {
    test.setTimeout(60_000);
    const sandbox = await mkdtemp(
        join(tmpdir(), "theleyria-release-candidate-"),
    );
    try {
        await Promise.all(
            [
                "src",
                "public",
                "astro.config.mjs",
                "astro-cli.env",
                "package.json",
                "package-lock.json",
                ".nvmrc",
                "wrangler.jsonc",
                "tsconfig.json",
            ].map((name) =>
                cp(resolve(name), join(sandbox, name), { recursive: true }),
            ),
        );
        await symlink(
            resolve("node_modules"),
            join(sandbox, "node_modules"),
            "dir",
        );
        const settings = join(sandbox, "src/data/site.json");
        const site = JSON.parse(await readFile(settings, "utf8"));
        await writeFile(
            settings,
            JSON.stringify({
                ...site,
                canonicalOrigin: exampleOrigin,
                indexingApproval: "owner-approved",
            }),
        );
        await run(
            process.execPath,
            [
                "--env-file=astro-cli.env",
                resolve("node_modules/astro/bin/astro.mjs"),
                "build",
            ],
            {
                cwd: sandbox,
                env: {
                    ...process.env,
                    THELEYRIA_FIXTURE_BUILD: "0",
                    THELEYRIA_INDEXING: "production",
                },
            },
        );
        const output = join(sandbox, "dist");
        const sitemap = await readFile(join(output, "sitemap.xml"), "utf8");
        expect(await readFile(join(output, "robots.txt"), "utf8")).toBe(
            `User-agent: *\nAllow: /\nSitemap: ${exampleOrigin}/sitemap.xml\n`,
        );
        const canonicals = [];
        for (const path of await htmlPaths(output)) {
            const file =
                path === "/"
                    ? "index.html"
                    : path === "/404"
                      ? "404.html"
                      : path.slice(1) + "/index.html";
            const html = await readFile(join(output, file), "utf8");
            expect(html).not.toMatch(
                /phase-02-fixture|12025550123|localhost|commercial-draft-only/,
            );
            const tags = await readSeo(page, html);
            if (
                ["/404", "/faq", "/portfolio", "/stories", "/journal"].includes(
                    path,
                )
            ) {
                expect(tags.canonical).toBeUndefined();
                expect(tags.robots).toBe("noindex, nofollow");
            } else {
                expect(tags.canonical).toBe(exampleOrigin + path);
                expect(tags.robots).toBeUndefined();
                canonicals.push(tags.canonical);
            }
            expect(JSON.stringify(tags.graph)).not.toMatch(
                /"price"|"aggregateRating"|"review"/,
            );
            const types = tags.graph.map(
                (item: { "@type": string }) => item["@type"],
            );
            if (path === "/") {
                expect(types).toEqual(["Organization", "WebSite"]);
                expect(tags.graph[0]).toMatchObject({
                    name: "TheLeyria",
                    email: "theleyria@gmail.com",
                    telephone: "+60134179637",
                    areaServed: "Malaysia and Singapore",
                    sameAs: [
                        "https://www.instagram.com/theleyria/",
                        "https://www.facebook.com/theleyria/",
                    ],
                });
                expect(tags.graph[0]).not.toHaveProperty("address");
                expect(tags.graph[0]).not.toHaveProperty("openingHours");
            }
            if (path.startsWith("/services/"))
                expect(types).toEqual(["BreadcrumbList", "Service"]);
            if (path.startsWith("/packages/"))
                expect(types).toEqual(["BreadcrumbList"]);
        }
        expect(
            [...sitemap.matchAll(/<loc>([^<]+)<\/loc>/g)]
                .map((match) => match[1])
                .sort(),
        ).toEqual(canonicals.sort());
        expect(canonicals).toHaveLength(24);
    } finally {
        await rm(sandbox, { recursive: true, force: true });
    }
});
