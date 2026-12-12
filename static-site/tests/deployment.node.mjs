import assert from "node:assert/strict";
import { test } from "node:test";
import { mkdtemp, mkdir, rm, symlink, writeFile } from "node:fs/promises";
import { tmpdir } from "node:os";
import { join } from "node:path";
import {
    assetBudget,
    freeLimits,
    hashArtifact,
    inventory,
    redirectsText,
    verifyOutput,
} from "../src/deployment/artifact.mjs";

test("Cloudflare Free accepts exact limits and flags internal headroom", () => {
    const files = Array.from({ length: freeLimits.files }, (_, i) => ({
        path: `file-${i}`,
        bytes: i === 0 ? freeLimits.bytesPerFile : 1,
    }));
    const output = assetBudget(files);
    assert.equal(output.remainingConservativeFiles, 0);
    assert.equal(output.remainingBytesForLargest, 0);
    assert.equal(output.warnings.length, 2);
    assert.throws(
        () => assetBudget([...files, { path: "extra", bytes: 1 }]),
        /Cloudflare Free allows 20000/,
    );
    assert.throws(
        () =>
            assetBudget([
                { path: "oversize.webp", bytes: freeLimits.bytesPerFile + 1 },
            ]),
        /oversize.webp.*25 MiB/,
    );
    assert.throws(() => assetBudget([], 0), /headroom percentage/);
});

test("artifact enumeration rejects symbolic links and hashes same-sized mutations", async () => {
    const root = await mkdtemp(join(tmpdir(), "theleyria-assets-"));
    try {
        const file = join(root, "index.html");
        await writeFile(file, "before");
        const first = await hashArtifact(root, await inventory(root));
        await writeFile(file, "change");
        const second = await hashArtifact(root, await inventory(root));
        assert.notEqual(first, second);
        await symlink(file, join(root, "symlink.html"));
        await assert.rejects(() => inventory(root), /Symbolic link/);
    } finally {
        await rm(root, { recursive: true, force: true });
    }
});

test("artifact allowlist rejects candidate JSON, Laravel sources and nested tests", async () => {
    const root = await mkdtemp(join(tmpdir(), "theleyria-artifact-"));
    try {
        for (const file of [
            "candidate-catalogue.json",
            "index.php",
            "_astro/arbitrary.js",
            "tests/example.html",
            ".env",
        ]) {
            const slash = file.lastIndexOf("/");
            if (slash !== -1)
                await mkdir(join(root, file.slice(0, slash)), {
                    recursive: true,
                });
            await writeFile(join(root, file), "placeholder");
            await assert.rejects(
                () =>
                    verifyOutput(
                        root,
                        { entries: [], policies: [], faqs: [], aliases: [] },
                        "preview",
                    ),
                /Unexpected artifact path/,
            );
            await rm(join(root, file));
        }
        await writeFile(
            join(root, "index.html"),
            '<meta name="robots" content="noindex, nofollow">phase-06-fixture',
        );
        await assert.rejects(
            () =>
                verifyOutput(
                    root,
                    { entries: [], policies: [], faqs: [], aliases: [] },
                    "preview",
                ),
            /test or draft marker/,
        );
        await writeFile(
            join(root, "index.html"),
            '<link rel="canonical" href="https://release-candidate.example.com/">',
        );
        await assert.rejects(
            () =>
                verifyOutput(
                    root,
                    { entries: [], policies: [], faqs: [], aliases: [] },
                    "preview",
                ),
            /Expected non-indexable HTML/,
        );
    } finally {
        await rm(root, { recursive: true, force: true });
    }
});

test("redirect rendering uses the approved static format and rule ceilings", () => {
    assert.match(redirectsText([]), /^#/);
    assert.equal(
        redirectsText([{ from: "/former", to: "/services" }]),
        "/former /services 301\n",
    );
    assert.throws(
        () =>
            redirectsText(
                Array.from({ length: 2001 }, (_, i) => ({
                    from: `/old-${i}`,
                    to: "/services",
                })),
            ),
        /2,000 static redirect rules/,
    );
    assert.throws(
        () =>
            redirectsText([{ from: `/${"a".repeat(1_000)}`, to: "/services" }]),
        /1,000-character/,
    );
});
