import { createHash } from "node:crypto";
import { execFileSync } from "node:child_process";
import { lstat, readFile, readdir, rm, writeFile } from "node:fs/promises";
import { basename, join } from "node:path";
import process from "node:process";
import {
    identifier,
    publicPages,
    validateCatalogue,
} from "../content-model/validation.ts";

export const freeLimits = { files: 20_000, bytesPerFile: 25 * 1024 ** 2 };
export const provenanceFile = ".deployment-artifact.json";
const controls = ["_headers", "_redirects"];
const exactPublicFiles = [
    "favicon.png",
    "licenses/jost-OFL.txt",
    "licenses/cormorant-garamond-OFL.txt",
];
const hashedAsset =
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

export function sourceVersion(root) {
    const git = (...args) =>
        execFileSync("git", args, {
            cwd: root,
            encoding: "utf8",
            stdio: ["ignore", "pipe", "ignore"],
        }).trim();
    try {
        const commit = git("rev-parse", "HEAD");
        const dirty = git("status", "--porcelain", "--", ".") !== "";
        return { commit, dirty };
    } catch {
        const commit = process.env.WORKERS_CI_COMMIT_SHA ?? "";
        return {
            commit: /^[a-f\d]{40}$/.test(commit) ? commit : null,
            dirty: null,
        };
    }
}

export async function hashArtifact(directory, files) {
    const hashes = [];
    for (const file of files)
        hashes.push([
            file.path,
            sha256(await readFile(join(directory, file.path))),
        ]);
    return sha256(JSON.stringify(hashes));
}

export async function writeDeploymentControls({
    directory,
    root,
    catalogue,
    mode,
}) {
    await Promise.all([
        writeFile(join(directory, "_headers"), headersText),
        writeFile(
            join(directory, "_redirects"),
            redirectsText(catalogue.aliases),
        ),
    ]);
    if (mode === "fixture") return;
    const files = await inventory(directory);
    assetBudget(files);
    const record = {
        mode,
        source: sourceVersion(root),
        sha256: await hashArtifact(directory, files),
    };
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
) {
    const paths = [
        ...publicPages,
        ...catalogue.entries.map((entry) => `/${identifier(entry)}`),
        ...catalogue.policies.map(({ slug }) => `/${slug}`),
    ];
    const expected = new Set([
        ...exactPublicFiles,
        ...controls,
        "404.html",
        "robots.txt",
        ...(mode === "production" ? ["sitemap.xml"] : []),
        ...paths.map((path) =>
            path === "/" ? "index.html" : `${path.slice(1)}/index.html`,
        ),
    ]);
    const files = await inventory(directory);
    const metrics = assetBudget(files, headroomPercent);
    for (const { path } of files) {
        if (!expected.delete(path) && !hashedAsset.test(path))
            throw new Error(
                `Unexpected artifact path: ${path}. Rebuild from approved static inputs.`,
            );
        if (!/\.(?:html|js|css|txt|xml)$/.test(path)) continue;
        const text = await readFile(join(directory, path), "utf8");
        if (fixtureMarkers.test(text))
            throw new Error(`A test or draft marker was found in ${path}.`);
        const noindex = /<meta name="robots" content="noindex, nofollow"/.test(
            text,
        );
        if (
            path.endsWith(".html") &&
            (mode === "preview" || path === "404.html") &&
            !noindex
        )
            throw new Error(`Expected non-indexable HTML in ${path}.`);
        if (
            mode === "preview" &&
            path.endsWith(".html") &&
            /<link rel="canonical"/.test(text)
        )
            throw new Error(`Unexpected canonical in preview HTML: ${path}`);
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
    if (mode === "preview" && robots !== "User-agent: *\nDisallow: /\n")
        throw new Error("Preview robots.txt must disallow crawling.");
    if (
        mode === "production" &&
        (!robots.includes("Allow: /\nSitemap: https://") ||
            !(await readFile(join(directory, "index.html"), "utf8")).includes(
                '<link rel="canonical"',
            ))
    )
        throw new Error(
            "Indexable build is missing its release canonical or sitemap declaration.",
        );
    return { files, metrics };
}
