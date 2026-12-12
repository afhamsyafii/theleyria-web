import { createHash } from "node:crypto";
import { execFileSync } from "node:child_process";
import { lstat, readFile, readdir, rm, writeFile } from "node:fs/promises";
import { basename, join } from "node:path";
import process from "node:process";
import { isDeepStrictEqual } from "node:util";
import { validateCatalogue } from "../content-model/validation.ts";
import { publicRoutes } from "../content-model/public-routes.ts";
import { verifyPageMetadata, verifySitemap } from "./seo.mjs";

export const freeLimits = { files: 20_000, bytesPerFile: 25 * 1024 ** 2 };
export const provenanceFile = ".deployment-artifact.json";
const controls = ["_headers", "_redirects"];
const exactPublicFiles = [
    "favicon.png",
    "licenses/jost-OFL.txt",
    "licenses/cormorant-garamond-OFL.txt",
];
export const releaseArtifact = "theleyria-static-manifest";
const generatedAsset =
    /^_astro\/[-a-z\d_.]+\.[a-z\d_-]{8,}\.(?:css|js|woff2|webp|png|avif|jpe?g)$/i;
const fixtureMarkers =
    /phase-\d+-fixture|Synthetic material|12025550123|commercial-draft-only|proposedAmount/i;
const sha256 = (bytes) => createHash("sha256").update(bytes).digest("hex");

export const headersText = [
    "/*",
    "  Content-Security-Policy: frame-ancestors 'none'",
    "  X-Content-Type-Options: nosniff",
    "  Referrer-Policy: strict-origin-when-cross-origin",
    "  Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=(), clipboard-write=(self)",
    "/_astro/*",
    "  Cache-Control: public, max-age=31536000, immutable",
    "",
].join("\n");

export function redirectsText(aliases) {
    const result = aliases.map(({ from, to }) => `${from} ${to} 301`);
    if (result.length > 2_000)
        throw new Error(
            "Cloudflare allows at most 2,000 static redirect rules. Review the approved aliases.",
        );
    if (result.some((line) => line.length > 1000))
        throw new Error(
            "A static redirect exceeds Cloudflare’s 1,000-character rule limit.",
        );
    return result.length
        ? result.join("\n") + "\n"
        : "# No approved legacy aliases.\n";
}

export async function readDeploymentCatalogue(path, mode) {
    return validateCatalogue(JSON.parse(await readFile(path, "utf8")), {
        filename: basename(path),
        mode,
    });
}

export async function inventory(directory) {
    const files = [];
    async function walk(relative) {
        const location = join(directory, relative);
        const stat = await lstat(location);
        if (stat.isSymbolicLink())
            throw new Error(`Symbolic link in artifact: ${relative || "."}`);
        if (stat.isDirectory()) {
            for (const entry of await readdir(location))
                await walk(relative ? `${relative}/${entry}` : entry);
        } else if (stat.isFile()) {
            files.push({ path: relative, bytes: stat.size });
        } else {
            throw new Error(`Unsupported artifact entry: ${relative}`);
        }
    }
    await walk("");
    return files.sort((a, b) => a.path.localeCompare(b.path));
}

export function assetBudget(files, headroomPercent = 90) {
    if (
        !Number.isFinite(headroomPercent) ||
        headroomPercent <= 0 ||
        headroomPercent > 100
    )
        throw new Error(
            "Artifact headroom percentage must be above 0 and at most 100.",
        );
    if (files.length > freeLimits.files)
        throw new Error(
            `Artifact has ${files.length} files. Cloudflare Free allows ${freeLimits.files} per version.`,
        );
    const largest = files.reduce(
        (result, file) =>
            !result || file.bytes > result.bytes ? file : result,
        null,
    );
    if (largest?.bytes > freeLimits.bytesPerFile)
        throw new Error(
            `${largest.path} is ${largest.bytes} bytes. Reduce it to at most 25 MiB for Cloudflare Free.`,
        );
    const warnings = [];
    const ratio = headroomPercent / 100;
    if (files.length >= freeLimits.files * ratio)
        warnings.push(
            `Artifact reached ${headroomPercent}% of the Free file-count limit.`,
        );
    if (largest?.bytes >= freeLimits.bytesPerFile * ratio)
        warnings.push(
            `${largest.path} reached ${headroomPercent}% of the Free per-file size limit.`,
        );
    return {
        files: files.length,
        publicFiles: files.filter((file) => !controls.includes(file.path))
            .length,
        controlFiles: files.filter((file) => controls.includes(file.path))
            .length,
        html: files.filter((file) => file.path.endsWith(".html")).length,
        webpVariants: files.filter((file) => file.path.endsWith(".webp"))
            .length,
        totalBytes: files.reduce((sum, file) => sum + file.bytes, 0),
        largest,
        remainingConservativeFiles: freeLimits.files - files.length,
        remainingBytesForLargest:
            freeLimits.bytesPerFile - (largest?.bytes ?? 0),
        warnings,
    };
}

const gitSha = /^[a-f\d]{40}$/;

export function sourceVersion(root, env = process.env) {
    const git = (...args) =>
        execFileSync("git", args, {
            cwd: root,
            encoding: "utf8",
            stdio: ["ignore", "pipe", "ignore"],
        }).trim();
    let commit;
    let dirty;
    try {
        commit = git("rev-parse", "HEAD");
        dirty =
            git(
                "status",
                "--porcelain",
                "--untracked-files=all",
                "--",
                ":/",
            ) !== "";
    } catch {
        // An environment hint is useful for offline checks without establishing a clean checkout.
        const hint = env.WORKERS_CI_COMMIT_SHA ?? env.GITHUB_SHA ?? "";
        return { commit: gitSha.test(hint) ? hint : null, dirty: null };
    }
    if (!gitSha.test(commit)) throw new Error("Invalid Git source commit.");
    for (const name of ["WORKERS_CI_COMMIT_SHA", "GITHUB_SHA"]) {
        if (env[name] !== undefined && env[name] !== commit)
            throw new Error(
                `${name} differs from the local Git source commit.`,
            );
    }
    return { commit, dirty };
}

async function hashFiles(directory, files) {
    const records = [];
    for (const { path, bytes } of files) {
        const fileBytes = await readFile(join(directory, path));
        if (fileBytes.byteLength !== bytes)
            throw new Error(
                `Artifact file size changed during verification: ${path}`,
            );
        records.push({ path, bytes, sha256: sha256(fileBytes) });
    }
    return records;
}

const aggregate = (records) =>
    sha256(JSON.stringify(records.map(({ path, sha256 }) => [path, sha256])));

export async function hashArtifact(directory, files) {
    return aggregate(await hashFiles(directory, files));
}

function assetCategory(path) {
    if (controls.includes(path)) return "deployment-control";
    if (path.endsWith(".html")) return "html";
    if (["robots.txt", "sitemap.xml"].includes(path)) return "seo";
    if (path.startsWith("licenses/")) return "license";
    if (path === "favicon.png") return "favicon";
    if (path.endsWith(".css")) return "stylesheet";
    if (path.endsWith(".js")) return "script";
    if (path.endsWith(".woff2")) return "font";
    return "responsive-raster";
}

const configurationFiles = [
    "package.json",
    "package-lock.json",
    ".nvmrc",
    "astro.config.mjs",
    "astro-cli.env",
    "wrangler.jsonc",
    "src/data/site.json",
    "src/data/public-content.json",
];

export async function createManifest(directory, root, files, mode) {
    const packageVersion = async (name) =>
        JSON.parse(
            await readFile(
                join(root, "node_modules", name, "package.json"),
                "utf8",
            ),
        ).version;
    const npm = execFileSync("npm", ["--version"], {
        cwd: root,
        encoding: "utf8",
    }).trim();
    const source = sourceVersion(root);
    const [inventory, astro, wrangler, configuration] = await Promise.all([
        hashFiles(directory, files),
        packageVersion("astro"),
        packageVersion("wrangler"),
        Promise.all(
            configurationFiles.map(async (path) => [
                path,
                sha256(await readFile(join(root, path))),
            ]),
        ),
    ]);
    return {
        schemaVersion: 1,
        mode,
        source,
        toolchain: { node: process.versions.node, npm, astro, wrangler },
        configuration: Object.fromEntries(configuration),
        sha256: aggregate(inventory),
        files: inventory.map((file) => ({
            ...file,
            category: assetCategory(file.path),
        })),
    };
}

export function requireManifestMatch(actual, expected, label) {
    if (!isDeepStrictEqual(actual, expected))
        throw new Error(
            `Artifact inventory or provenance does not match ${label}. Rebuild from the reviewed inputs.`,
        );
}

export async function writeDeploymentControls({
    directory,
    root,
    catalogue,
    mode,
    canonicalOrigin,
}) {
    await Promise.all([
        writeFile(join(directory, "_headers"), headersText),
        writeFile(
            join(directory, "_redirects"),
            redirectsText(catalogue.aliases),
        ),
    ]);
    if (mode === "fixture") return;
    const { files } = await verifyOutput(
        directory,
        catalogue,
        mode,
        undefined,
        canonicalOrigin,
    );
    const record = await createManifest(directory, root, files, mode);
    const destination = join(root, provenanceFile);
    await rm(destination, { force: true });
    await writeFile(destination, JSON.stringify(record, null, 2) + "\n", {
        flag: "wx",
    });
}

export async function verifyOutput(
    directory,
    catalogue,
    mode,
    headroomPercent,
    canonicalOrigin,
) {
    if (mode === "production" && !canonicalOrigin)
        throw new Error(
            "An approved canonical origin is required for production verification.",
        );
    const routes = publicRoutes(catalogue);
    const htmlPaths = new Map(
        routes.map(({ path, indexable }) => [
            path === "/" ? "index.html" : `${path.slice(1)}/index.html`,
            mode === "production" && indexable
                ? new URL(path, canonicalOrigin).href
                : undefined,
        ]),
    );
    const expected = new Set([
        ...exactPublicFiles,
        ...controls,
        "404.html",
        "robots.txt",
        ...(mode === "production" ? ["sitemap.xml"] : []),
        ...htmlPaths.keys(),
    ]);
    const files = await inventory(directory);
    const metrics = assetBudget(files, headroomPercent);
    for (const { path } of files) {
        if (!expected.delete(path) && !generatedAsset.test(path))
            throw new Error(
                `Unexpected artifact path: ${path}. Rebuild from approved static inputs.`,
            );
        if (!/\.(?:html|js|css|txt|xml)$/.test(path)) continue;
        const text = await readFile(join(directory, path), "utf8");
        if (fixtureMarkers.test(text))
            throw new Error(`A test or draft marker was found in ${path}.`);
        if (path.endsWith(".html"))
            verifyPageMetadata(text, path, htmlPaths.get(path));
    }
    if (expected.size)
        throw new Error(
            `Missing required output: ${Array.from(expected).join(", ")}.`,
        );
    if (
        (await readFile(join(directory, "_headers"), "utf8")) !== headersText ||
        (await readFile(join(directory, "_redirects"), "utf8")) !==
            redirectsText(catalogue.aliases)
    )
        throw new Error(
            "Generated Cloudflare controls do not match the reviewed policy and aliases.",
        );
    const robots = await readFile(join(directory, "robots.txt"), "utf8");
    if (mode === "production") {
        if (
            robots !==
            `User-agent: *\nAllow: /\nSitemap: ${new URL("/sitemap.xml", canonicalOrigin).href}\n`
        )
            throw new Error(
                "Production robots.txt must declare the approved sitemap.",
            );
        verifySitemap(
            await readFile(join(directory, "sitemap.xml"), "utf8"),
            new Set([...htmlPaths.values()].filter(Boolean)),
        );
    } else if (robots !== "User-agent: *\nDisallow: /\n") {
        throw new Error("Preview robots.txt must disallow crawling.");
    }
    return { files, metrics };
}
