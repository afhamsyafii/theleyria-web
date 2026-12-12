import assert from "node:assert/strict";
import { Buffer } from "node:buffer";
import { execFileSync } from "node:child_process";
import { createHash } from "node:crypto";
import { mkdtemp, readFile, rm, writeFile } from "node:fs/promises";
import { tmpdir } from "node:os";
import { join } from "node:path";
import { test } from "node:test";
import {
    exceptionRecord,
    maxExpiry,
    readExceptionEvidence,
    signingNamespace,
    verifyOwnerAcceptance,
} from "../src/deployment/audit-exception.mjs";
import { requireManifestMatch } from "../src/deployment/artifact.mjs";
import {
    requireExceptionJobs,
    requireTrustedRun,
} from "../src/deployment/release.mjs";
import policy from "../src/deployment/reviewed-audit.json" with { type: "json" };

const sha256 = (value) => createHash("sha256").update(value).digest("hex");
const commit = "a".repeat(40);
const repository = { full_name: "afhamsyafii/theleyria-web" };
const run = {
    id: 51,
    run_attempt: 3,
    repository,
    head_repository: repository,
    path: ".github/workflows/static-foundation.yml",
    head_sha: commit,
    head_branch: "main",
    event: "push",
    status: "completed",
    conclusion: "failure",
};
const completed = "2026-12-12T12:00:00Z";
const manifest = {
    mode: "preview",
    source: { commit, dirty: false },
    configuration: {
        "package-lock.json": policy.lockfileSha256,
        ...policy.buildConfiguration,
    },
    toolchain: { node: "24.22.3", npm: "11.19.1", astro: "7.5.0" },
    sha256: "d".repeat(64),
    files: [{ path: "index.html", sha256: "e".repeat(64) }],
};
const verify = {
    name: "verify",
    conclusion: "success",
    completed_at: completed,
};
const audit = {
    name: "dependency-audit",
    conclusion: "failure",
    completed_at: completed,
    steps: [
        { name: "Capture npm audit evidence", conclusion: "success" },
        { name: "Upload npm audit evidence", conclusion: "success" },
        { name: "Enforce original npm audit exit", conclusion: "failure" },
    ],
};
const report = () => ({
    auditReportVersion: 2,
    metadata: { vulnerabilities: globalThis.structuredClone(policy.counts) },
    vulnerabilities: globalThis.structuredClone(policy.vulnerabilities),
});
const tree = () => ({
    dependencies: {
        astro: {
            version: "7.5.0",
            dependencies: {
                svgo: {
                    version: "4.1.0",
                    dependencies: {
                        "css-select": {
                            version: "6.0.0",
                            dependencies: { "css-what": { version: "7.0.0" } },
                        },
                        "css-what": { version: "7.0.0" },
                    },
                },
            },
        },
    },
});

async function temporary(t) {
    const directory = await mkdtemp(
        join(tmpdir(), "theleyria-test-exception-"),
    );
    t.after(() => rm(directory, { recursive: true, force: true }));
    return directory;
}

async function writeEvidence(
    directory,
    { contents = report(), dependencies = tree(), overrides = {} } = {},
) {
    const files = {
        "npm-audit.json": JSON.stringify(contents),
        "npm-audit.stderr.txt": "",
        "npm-audit.exit.txt": "1\n",
        "npm-dependencies.json": JSON.stringify(dependencies),
    };
    const metadata = {
        schemaVersion: 1,
        repository: repository.full_name,
        commit,
        runId: "51",
        attempt: 3,
        node: "24.22.3",
        npm: "11.19.1",
        exitStatus: 1,
        lockfileSha256: policy.lockfileSha256,
        files: Object.fromEntries(
            Object.entries(files).map(([name, bytes]) => [name, sha256(bytes)]),
        ),
        ...overrides,
    };
    await Promise.all(
        Object.entries({
            ...files,
            "audit-evidence.json": JSON.stringify(metadata),
        }).map(([name, bytes]) => writeFile(join(directory, name), bytes)),
    );
}

test("The green audit passes normally and a red audit needs exactly the documented failure", () => {
    requireTrustedRun(
        { ...run, conclusion: "success" },
        [verify, { ...audit, conclusion: "success" }],
        commit,
        "51",
        true,
    );
    requireTrustedRun(run, [verify, audit], commit, "51", false);
    assert.equal(requireExceptionJobs(run, [verify, audit]), completed);
    assert.throws(
        () => requireTrustedRun(run, [verify, audit], commit, "51", true),
        /successful dependency audit/,
    );
    assert.throws(
        () =>
            requireTrustedRun(
                run,
                [{ ...verify, conclusion: "failure" }, audit],
                commit,
                "51",
                false,
            ),
        /verify job/,
    );
    assert.throws(
        () =>
            requireTrustedRun(
                { ...run, head_sha: "b".repeat(40) },
                [verify, audit],
                commit,
                "51",
                false,
            ),
        /exact main commit/,
    );
    assert.throws(
        () =>
            requireExceptionJobs(run, [
                verify,
                { ...audit, steps: audit.steps.slice(1) },
            ]),
        /evidence collection/,
    );
    assert.throws(
        () =>
            requireExceptionJobs(run, [
                verify,
                audit,
                { name: "extra", conclusion: "failure" },
            ]),
        /only the original/,
    );
});

for (const [name, mutate] of Object.entries({
    "unknown advisory": (data) => {
        data.vulnerabilities["css-what"].via[0].url =
            "https://github.com/advisories/GHSA-0000-0000-0000";
    },
    "new vulnerability": (data) => {
        data.vulnerabilities.extra = data.vulnerabilities.astro;
    },
    "changed severity": (data) => {
        data.vulnerabilities["css-what"].via[0].severity = "high";
    },
    "changed scope": (data) => {
        data.vulnerabilities["css-what"].via[0].range = "*";
    },
    "new affected instance": (data) => {
        data.vulnerabilities["css-what"].nodes.push(
            "node_modules/extra/node_modules/css-what",
        );
    },
    "audit service errors": (data) => {
        data.error = { code: "EAUDIT" };
    },
})) {
    test(`Exception rejects ${name} even with updated evidence hashes`, async (t) => {
        const directory = await temporary(t);
        const contents = report();
        mutate(contents);
        await writeEvidence(directory, { contents });
        await assert.rejects(
            readExceptionEvidence(directory, manifest, run),
            /exact reviewed advisory scope/,
        );
    });
}

test("Audit evidence binds the run and attempt, raw bytes, installed tree and lockfile", async (t) => {
    const directory = await temporary(t);
    await assert.rejects(
        readExceptionEvidence(directory, manifest, run),
        /ENOENT/,
    );
    await writeEvidence(directory);
    const result = await readExceptionEvidence(directory, manifest, run);
    assert.equal(result.advisories.length, 3);
    await assert.rejects(
        readExceptionEvidence(directory, manifest, { ...run, run_attempt: 4 }),
        /reviewed run, attempt/,
    );
    await writeFile(join(directory, "npm-audit.stderr.txt"), "changed");
    await assert.rejects(
        readExceptionEvidence(directory, manifest, run),
        /reviewed run, attempt/,
    );
    await writeEvidence(directory);
    await assert.rejects(
        readExceptionEvidence(
            directory,
            {
                ...manifest,
                configuration: {
                    ...manifest.configuration,
                    "astro.config.mjs": "changed",
                },
            },
            run,
        ),
        /SVG build configuration/,
    );
    const dependencies = tree();
    dependencies.dependencies.astro.dependencies.svgo.dependencies[
        "css-what"
    ].version = "8.1.0";
    await writeEvidence(directory, { dependencies });
    await assert.rejects(
        readExceptionEvidence(directory, manifest, run),
        /Installed dependencies or lockfile/,
    );
    const lockfileSha256 = "5".repeat(64);
    await writeEvidence(directory, { overrides: { lockfileSha256 } });
    await assert.rejects(
        readExceptionEvidence(
            directory,
            {
                ...manifest,
                configuration: { "package-lock.json": lockfileSha256 },
            },
            run,
        ),
        /Installed dependencies or lockfile/,
    );
});

test("A real synthetic SSH signature binds exact release evidence and a limited UTC approval", async (t) => {
    const directory = await temporary(t);
    await writeEvidence(directory);
    const scope = await readExceptionEvidence(directory, manifest, run);
    const record = exceptionRecord(
        manifest,
        JSON.stringify(manifest),
        run,
        scope,
        completed,
    );
    const key = join(directory, "test-key");
    const other = join(directory, "untrusted-test-key");
    const acceptancePath = join(directory, "test-acceptance.json");
    const ssh = (...args) =>
        execFileSync("ssh-keygen", args, { stdio: "ignore" });
    for (const path of [key, other])
        ssh("-q", "-t", "ed25519", "-N", "", "-f", path);
    const approval = {
        ...record,
        approvedAt: "2026-12-12T12:05:00Z",
        expiresAt: maxExpiry,
        rationale: "isolated unit test",
    };
    await writeFile(acceptancePath, JSON.stringify(approval));
    const options = {
        record,
        acceptancePath,
        publicKeyPath: `${key}.pub`,
        now: Date.parse("2026-12-12T12:06:00Z"),
    };
    await assert.rejects(
        verifyOwnerAcceptance({ ...options, publicKeyPath: undefined }),
        /independently pinned/,
    );
    await assert.rejects(verifyOwnerAcceptance(options), /signature/);
    ssh("-Y", "sign", "-f", key, "-n", signingNamespace, acceptancePath);
    await verifyOwnerAcceptance(options);

    await assert.rejects(
        verifyOwnerAcceptance({ ...options, publicKeyPath: `${other}.pub` }),
        /signature/,
    );
    await assert.rejects(
        verifyOwnerAcceptance({ ...options, now: Date.parse(maxExpiry) }),
        /expired/,
    );
    await assert.rejects(
        verifyOwnerAcceptance({ ...options, now: Date.parse(completed) }),
        /timestamp/,
    );
    for (const change of [
        { commit: "b".repeat(40) },
        { attempt: 4 },
        { auditReportSha256: "a".repeat(64) },
        { artifactSha256: "a".repeat(64) },
        { releaseManifestSha256: "a".repeat(64) },
        { configuration: {} },
    ]) {
        await assert.rejects(
            verifyOwnerAcceptance({
                ...options,
                record: { ...record, ...change },
            }),
            /scope/,
        );
    }

    const bytes = await readFile(acceptancePath);
    await writeFile(acceptancePath, Buffer.concat([bytes, Buffer.from("\n")]));
    await assert.rejects(verifyOwnerAcceptance(options), /signature/);
    for (const change of [
        { expiresAt: "2027-01-12T00:00:01Z" },
        { approvedAt: "2026-12-11T12:00:00Z" },
        { rationale: "" },
    ]) {
        await writeFile(
            acceptancePath,
            JSON.stringify({ ...approval, ...change }),
        );
        await assert.rejects(
            verifyOwnerAcceptance(options),
            /timestamp|rationale/,
        );
    }
    assert.throws(
        () =>
            requireManifestMatch(
                manifest,
                { ...manifest, files: [] },
                "hosted manifest",
            ),
        /does not match/,
    );
    assert.throws(
        () =>
            requireManifestMatch(
                manifest,
                { ...manifest, sha256: "5".repeat(64) },
                "hosted manifest",
            ),
        /does not match/,
    );
});
