import assert from "node:assert/strict";
import { execFileSync } from "node:child_process";
import { mkdir, mkdtemp, rm, symlink, writeFile } from "node:fs/promises";
import { tmpdir } from "node:os";
import { join } from "node:path";
import { test } from "node:test";
import {
    createManifest,
    headersText,
    inventory,
    redirectsText,
    requireManifestMatch,
    sourceVersion,
    verifyOutput,
} from "../src/deployment/artifact.mjs";
import {
    requireCleanReleaseSource,
    requireTrustedRun,
} from "../src/deployment/release.mjs";
import { verifyPageMetadata, verifySitemap } from "../src/deployment/seo.mjs";

const origin = "https://release-candidate.example.com";
const canonical = (href = `${origin}/services`) =>
    `<link rel="canonical" href="${href}">`;
const noindex = '<meta name="robots" content="noindex, nofollow">';
const html = (head) =>
    `<!doctype html><html><head>${head}</head><body></body></html>`;
const namespace = "http://www.sitemaps.org/schemas/sitemap/0.9";
const sitemap = (urls) =>
    `<urlset xmlns="${namespace}">${urls.map((url) => `<url><loc>${url}</loc></url>`).join("")}</urlset>`;
const services = `${origin}/services`;
const expectedUrls = new Set([`${origin}/`, services]);

test("SEO accepts case-insensitive canonical metadata and sitemap content in any order", () => {
    verifyPageMetadata(
        html(
            `<!-- ${canonical()} --><LINK HREF="${services}" rel="CANONICAL">`,
        ),
        "services/index.html",
        services,
    );
    verifyPageMetadata(html(noindex), "404.html");
    verifySitemap(sitemap([services, `${origin}/`]), expectedUrls);
});

for (const [label, head] of Object.entries({
    missing: "",
    duplicate: canonical() + canonical(),
    "duplicate attribute": `<link rel="canonical" href="${services}" href="${services}">`,
    "wrong host": canonical("https://other.example.com/services"),
    "insecure protocol": canonical(
        "http://release-candidate.example.com/services",
    ),
    "wrong path": canonical(`${origin}/packages`),
    "trailing slash": canonical(`${services}/`),
    "query string": canonical(`${services}?from=ad`),
    fragment: canonical(`${services}#top`),
    "unavailable path": canonical(`${origin}/portfolio`),
    "fixture path": canonical(`${origin}/stories/synthetic`),
    "conflicting robots": canonical() + noindex,
    "crawler override":
        canonical() + '<meta name="googlebot" content="noindex">',
    "script false positive": `<script type="application/json">${JSON.stringify(canonical())}</script>`,
})) {
    test(`SEO rejects ${label} on an eligible page`, () => {
        assert.throws(
            () =>
                verifyPageMetadata(html(head), "services/index.html", services),
            /canonical|robots|Duplicate SEO/,
        );
    });
}

for (const [label, head] of Object.entries({
    "missing noindex": "",
    "duplicate noindex": noindex + noindex,
    "conflicting crawler": noindex + '<meta name="googlebot" content="index">',
    "indexable error": '<meta name="robots" content="index, follow">',
    "canonical on excluded page": noindex + canonical(),
})) {
    test(`SEO rejects ${label} on a non-indexable page`, () => {
        assert.throws(
            () => verifyPageMetadata(html(head), "404.html"),
            /non-indexable HTML/,
        );
    });
}

for (const [label, xml] of Object.entries({
    missing: sitemap([services]),
    duplicate: sitemap([...expectedUrls, services]),
    malformed: sitemap([...expectedUrls]).replace("</loc>", ""),
    "wrong namespace": sitemap([...expectedUrls]).replace(
        namespace,
        "https://example.com/ns",
    ),
    "invalid entity": sitemap([...expectedUrls]).replace(
        "services",
        "&remote;",
    ),
    "second loc": sitemap([...expectedUrls]).replace(
        "</loc>",
        "</loc><loc>duplicate</loc>",
    ),
    "nested element": sitemap([...expectedUrls]).replace(
        "services",
        "<em>services</em>",
    ),
    doctype: `<!DOCTYPE urlset SYSTEM "https://example.com/remote.dtd">${sitemap([...expectedUrls])}`,
    ...Object.fromEntries(
        [
            "https://wrong.example.com/services",
            services + "?from=ad",
            services + "#top",
            services + "/",
            ...[
                "/private",
                "/login",
                "/admin",
                "/stories/synthetic",
                "/old",
                "/404",
                "/portfolio",
            ].map((path) => origin + path),
        ].map((url) => [url, sitemap([...expectedUrls, url])]),
    ),
})) {
    test(`Sitemap rejects ${label}`, () => {
        assert.throws(
            () => verifySitemap(xml, expectedUrls),
            /Invalid sitemap/,
        );
    });
}

const firstCommit = "a".repeat(40);
const secondCommit = "b".repeat(40);
const trustedRun = {
    id: 34,
    run_attempt: 1,
    repository: { full_name: "afhamsyafii/theleyria-web" },
    head_repository: { full_name: "afhamsyafii/theleyria-web" },
    path: ".github/workflows/static-foundation.yml",
    head_sha: firstCommit,
    head_branch: "main",
    event: "push",
    status: "completed",
    conclusion: "success",
};
const verify = { name: "verify", conclusion: "success" };
const audit = { name: "dependency-audit", conclusion: "success" };
const clean = { commit: firstCommit, dirty: false };

test("Release requires an authenticated run from the reviewed workflow, SHA and main", () => {
    requireCleanReleaseSource(clean);
    requireTrustedRun(trustedRun, [verify, audit], firstCommit, "34", true);
    for (const change of [
        { id: 99 },
        { head_sha: secondCommit },
        { head_branch: "release" },
        { event: "pull_request" },
        { head_repository: { full_name: "foreign/theleyria-web" } },
        { repository: { full_name: "foreign/theleyria-web" } },
        { path: ".github/workflows/other.yml" },
        { status: "in_progress" },
        { run_attempt: 0 },
    ]) {
        assert.throws(
            () =>
                requireTrustedRun(
                    { ...trustedRun, ...change },
                    [verify, audit],
                    firstCommit,
                    "34",
                    false,
                ),
            /CI evidence/,
        );
    }
    assert.throws(
        () => requireTrustedRun(trustedRun, [audit], firstCommit, "34", true),
        /verify job/,
    );
    assert.throws(
        () => requireCleanReleaseSource(clean, "feature"),
        /reviewed main/,
    );
    assert.throws(
        () => requireCleanReleaseSource({ ...clean, dirty: true }),
        /clean local Git/,
    );
    assert.throws(
        () => requireCleanReleaseSource({ ...clean, dirty: null }),
        /clean local Git/,
    );
    assert.throws(
        () => requireCleanReleaseSource({ ...clean, commit: "invalid" }),
        /clean local Git/,
    );
});

test("A red audit still permits inspection but prevents deployment", () => {
    const run = { ...trustedRun, conclusion: "failure" };
    requireTrustedRun(run, [verify], firstCommit, "34", false);
    assert.throws(
        () => requireTrustedRun(run, [verify], firstCommit, "34", true),
        /dependency audit/,
    );
});

test("Git provenance detects tracked/untracked changes and refuses conflicting CI identifiers", async (t) => {
    const root = await mkdtemp(join(tmpdir(), "theleyria-git-"));
    t.after(() => rm(root, { recursive: true, force: true }));
    assert.deepEqual(sourceVersion(root, {}), { commit: null, dirty: null });
    assert.deepEqual(
        sourceVersion(root, { WORKERS_CI_COMMIT_SHA: firstCommit }),
        { commit: firstCommit, dirty: null },
    );
    const git = (...args) =>
        execFileSync("git", args, {
            cwd: root,
            encoding: "utf8",
            stdio: ["ignore", "pipe", "pipe"],
        }).trim();
    git("init", "--quiet");
    const app = join(root, "static-site");
    await mkdir(app);
    await writeFile(join(app, "source"), "original");
    git("add", ".");
    git(
        "-c",
        "user.name=Test",
        "-c",
        "user.email=test@example.com",
        "commit",
        "--quiet",
        "-m",
        "Fixture",
    );
    const commit = git("rev-parse", "HEAD");
    assert.deepEqual(
        sourceVersion(app, {
            WORKERS_CI_COMMIT_SHA: commit,
            GITHUB_SHA: commit,
        }),
        { commit, dirty: false },
    );
    assert.throws(
        () => sourceVersion(app, { WORKERS_CI_COMMIT_SHA: firstCommit }),
        /WORKERS_CI_COMMIT_SHA differs/,
    );
    assert.throws(
        () => sourceVersion(app, { GITHUB_SHA: "malformed" }),
        /GITHUB_SHA differs/,
    );
    await writeFile(join(app, "source"), "modified");
    assert.equal(sourceVersion(app, {}).dirty, true);
    git("restore", ".");
    await writeFile(join(app, "untracked"), "");
    assert.equal(sourceVersion(app, {}).dirty, true);
    await rm(join(app, "untracked"));
    await writeFile(join(root, "repository-workflow"), "");
    assert.equal(sourceVersion(app, {}).dirty, true);
});

const catalogue = { aliases: [], faqs: [], entries: [], policies: [] };
function configFiles(root) {
    return Promise.all(
        [
            "package.json",
            "package-lock.json",
            ".nvmrc",
            "astro.config.mjs",
            "astro-cli.env",
            "wrangler.jsonc",
            "src/data/site.json",
            "src/data/public-content.json",
        ].map((path) => writeFile(join(root, path), "{}")),
    );
}

test("Exact independent inventory rejects mutations even when candidate builds a matching sidecar", async (t) => {
    const root = await mkdtemp(join(tmpdir(), "theleyria-inventory-"));
    t.after(() => rm(root, { recursive: true, force: true }));
    const directory = join(root, "dist");
    await Promise.all([
        mkdir(join(root, "src/data"), { recursive: true }),
        mkdir(join(directory, "_astro"), { recursive: true }),
        mkdir(join(directory, "licenses"), { recursive: true }),
        symlink(
            join(import.meta.dirname, "../node_modules"),
            join(root, "node_modules"),
            "dir",
        ),
    ]);
    await configFiles(root);
    const assets = {
        "index.html": html(noindex),
        "404.html": html(noindex),
        "robots.txt": "User-agent: *\nDisallow: /\n",
        "favicon.png": "favicon",
        "licenses/jost-OFL.txt": "font license",
        "licenses/cormorant-garamond-OFL.txt": "font license",
        _headers: headersText,
        _redirects: redirectsText([]),
        "_astro/generated.abcdefgh.css": "body {}",
        "_astro/generated.abcdefgh.js": "void 0;",
        "_astro/generated.abcdefgh.webp": "image",
    };
    for (const path of [
        "about",
        "experience",
        "portfolio",
        "stories",
        "services",
        "packages",
        "journal",
        "faq",
        "contact",
    ])
        assets[`${path}/index.html`] = html(noindex);
    for (const [path, contents] of Object.entries(assets)) {
        const destination = join(directory, path);
        await mkdir(join(destination, ".."), { recursive: true });
        await writeFile(destination, contents);
    }
    const snapshot = async () =>
        createManifest(directory, root, await inventory(directory), "preview");
    const expected = await snapshot();
    requireManifestMatch(await snapshot(), expected, "trusted evidence");
    for (const [path, contents] of Object.entries({
        "_astro/unexpected.abcdefgh.css": "body {}",
        "_astro/unexpected.abcdefgh.js": "void 0;",
        "_astro/unexpected.abcdefgh.webp": "image",
        "_astro/generated.abcdefgh.css": null,
        "_astro/generated.abcdefgh.js": "void 1;",
        "_astro/generated.abcdefgh.webp": "bigger image",
        _headers: "# changed",
        "index.html": html(noindex) + " ",
    })) {
        const destination = join(directory, path);
        if (contents === null) await rm(destination);
        else await writeFile(destination, contents);
        const forged = await snapshot();
        requireManifestMatch(forged, await snapshot(), "recomputed sidecar");
        assert.throws(
            () => requireManifestMatch(forged, expected, "trusted evidence"),
            /inventory or provenance/,
        );
        if (Object.hasOwn(assets, path))
            await writeFile(destination, assets[path]);
        else await rm(destination);
    }
    for (const marker of [
        "12025550123",
        "phase-06-fixture",
        "commercial-draft-only",
    ]) {
        await writeFile(join(directory, "index.html"), html(noindex) + marker);
        await assert.rejects(
            () => verifyOutput(directory, catalogue, "preview"),
            /test or draft marker/,
        );
    }
    for (const corrupt of [
        {},
        null,
        { ...expected, mode: "production" },
        { ...expected, source: { commit: secondCommit, dirty: false } },
    ]) {
        assert.throws(
            () => requireManifestMatch(expected, corrupt, "approved evidence"),
            /inventory or provenance/,
        );
    }
    await writeFile(join(root, "package-lock.json"), '{"different":true}');
    assert.throws(
        () =>
            requireManifestMatch(
                expected,
                { ...expected, configuration: {} },
                "approved evidence",
            ),
        /inventory or provenance/,
    );
    assert.notDeepEqual(
        (await snapshot()).configuration,
        expected.configuration,
    );
});
