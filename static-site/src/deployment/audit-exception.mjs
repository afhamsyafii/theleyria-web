import { execFileSync } from "node:child_process";
import { createHash } from "node:crypto";
import { mkdtemp, readFile, realpath, rm, writeFile } from "node:fs/promises";
import { tmpdir } from "node:os";
import { isAbsolute, join, relative, sep } from "node:path";
import { fileURLToPath } from "node:url";
import { isDeepStrictEqual } from "node:util";
import reviewed from "./reviewed-audit.json" with { type: "json" };

export const owner = "afhamsyafii";
export const signingNamespace = "theleyria-release";
export const maxExpiry = "2027-01-12T00:00:00Z";
export const auditArtifact = "theleyria-npm-audit";
const sha256 = (bytes) => createHash("sha256").update(bytes).digest("hex");
const evidenceFiles = [
    "npm-audit.json",
    "npm-audit.stderr.txt",
    "npm-audit.exit.txt",
    "npm-dependencies.json",
];

const cssWhat = { version: "7.0.0" };
const reviewedDependencies = {
    astro: {
        version: "7.5.0",
        dependencies: {
            svgo: {
                version: "4.1.0",
                dependencies: {
                    "css-select": {
                        version: "6.0.0",
                        dependencies: { "css-what": cssWhat },
                    },
                    "css-what": cssWhat,
                },
            },
        },
    },
};

function dependencyTree(dependencies) {
    return Object.fromEntries(
        Object.entries(dependencies).map(([name, entry]) => [
            name,
            {
                version: entry.version,
                ...(entry.dependencies
                    ? { dependencies: dependencyTree(entry.dependencies) }
                    : {}),
            },
        ]),
    );
}

export async function readExceptionEvidence(directory, manifest, run) {
    const evidence = await readFile(join(directory, "audit-evidence.json"));
    const outputs = Object.fromEntries(
        await Promise.all(
            evidenceFiles.map(async (name) => [
                name,
                await readFile(join(directory, name)),
            ]),
        ),
    );
    const audit = JSON.parse(outputs["npm-audit.json"]);
    const tree = JSON.parse(outputs["npm-dependencies.json"]);
    const metadata = JSON.parse(evidence);
    // The lockfile and installed tree must both match the reviewed dependency paths.
    const lockfileSha256 = manifest.configuration["package-lock.json"];
    const files = Object.fromEntries(
        evidenceFiles.map((name) => [name, sha256(outputs[name])]),
    );
    const expectedMetadata = {
        schemaVersion: 1,
        repository: run.repository.full_name,
        commit: manifest.source.commit,
        runId: String(run.id),
        attempt: run.run_attempt,
        node: manifest.toolchain.node,
        npm: manifest.toolchain.npm,
        exitStatus: 1,
        lockfileSha256,
        files,
    };
    if (
        !isDeepStrictEqual(metadata, expectedMetadata) ||
        outputs["npm-audit.exit.txt"].toString() !== "1\n"
    )
        throw new Error(
            "Audit evidence does not match the reviewed run, attempt, source or artifact.",
        );
    if (
        lockfileSha256 !== reviewed.lockfileSha256 ||
        tree.problems?.length ||
        !isDeepStrictEqual(
            dependencyTree(tree.dependencies),
            reviewedDependencies,
        )
    )
        throw new Error(
            "Installed dependencies or lockfile differ from the reviewed exception.",
        );
    if (
        manifest.toolchain.astro !== reviewedDependencies.astro.version ||
        Object.entries(reviewed.buildConfiguration).some(
            ([path, hash]) => manifest.configuration[path] !== hash,
        )
    )
        throw new Error(
            "Astro toolchain or SVG build configuration differs from the reviewed exception.",
        );
    if (
        audit.error ||
        audit.auditReportVersion !== reviewed.reportVersion ||
        !isDeepStrictEqual(audit.vulnerabilities, reviewed.vulnerabilities) ||
        !isDeepStrictEqual(audit.metadata?.vulnerabilities, reviewed.counts)
    )
        throw new Error(
            "npm audit does not match the exact reviewed advisory scope.",
        );

    return {
        dependencies: reviewedDependencies,
        advisories: reviewed.vulnerabilities["css-what"].via.map(({ url }) =>
            url.split("/").at(-1),
        ),
        auditEvidenceSha256: sha256(evidence),
        auditReportSha256: files["npm-audit.json"],
    };
}

export function exceptionRecord(
    manifest,
    rawManifest,
    run,
    audit,
    evidenceCompletedAt,
) {
    return {
        schemaVersion: 1,
        owner,
        repository: run.repository.full_name,
        commit: manifest.source.commit,
        runId: String(run.id),
        attempt: run.run_attempt,
        evidenceCompletedAt,
        mode: manifest.mode,
        artifactSha256: manifest.sha256,
        releaseManifestSha256: sha256(rawManifest),
        configuration: manifest.configuration,
        toolchain: manifest.toolchain,
        ...audit,
    };
}

const utc = (value) => {
    if (
        typeof value !== "string" ||
        !/^\d{4}-\d\d-\d\dT\d\d:\d\d:\d\dZ$/.test(value)
    )
        return NaN;
    const timestamp = Date.parse(value);
    if (
        !Number.isFinite(timestamp) ||
        new Date(timestamp).toISOString() !== value.replace("Z", ".000Z")
    )
        return NaN;
    return timestamp;
};

export async function verifyOwnerAcceptance({
    record,
    acceptancePath,
    publicKeyPath,
    now = Date.now(),
}) {
    if (!acceptancePath || !publicKeyPath)
        throw new Error(
            "The release exception requires a signed acceptance and an independently pinned owner public key.",
        );

    const keyPath = await realpath(publicKeyPath);
    const repository = await realpath(
        fileURLToPath(new URL("../../../", import.meta.url)),
    );
    const keyLocation = relative(repository, keyPath);
    if (
        !isAbsolute(keyLocation) &&
        keyLocation !== ".." &&
        !keyLocation.startsWith(`..${sep}`)
    )
        throw new Error("Pin the owner public key outside the repository.");
    const key = (await readFile(keyPath, "utf8"))
        .trim()
        .match(/^ssh-ed25519 ([A-Za-z0-9+/]+={0,2})(?: [^\r\n]*)?$/);
    if (!key)
        throw new Error("Use one independently pinned Ed25519 public key.");

    const raw = await readFile(acceptancePath);
    const { approvedAt, expiresAt, rationale, ...scope } = JSON.parse(raw);
    if (!isDeepStrictEqual(scope, record))
        throw new Error(
            "Owner acceptance scope does not match the verified release and audit evidence.",
        );
    const approved = utc(approvedAt);
    const expires = utc(expiresAt);
    if (
        !(
            approved >= utc(record.evidenceCompletedAt) &&
            approved <= now &&
            now < expires &&
            expires <= utc(maxExpiry) &&
            approved < expires
        ) ||
        typeof rationale !== "string" ||
        !rationale.trim()
    )
        throw new Error(
            "Owner acceptance is expired or has an invalid approval timestamp, UTC expiry or rationale.",
        );

    const temporary = await mkdtemp(join(tmpdir(), "theleyria-owner-signers-"));
    try {
        const allowed = join(temporary, "allowed_signers");
        await writeFile(allowed, `${owner} ssh-ed25519 ${key[1]}\n`, {
            mode: 0o600,
        });
        try {
            execFileSync(
                "ssh-keygen",
                [
                    "-Y",
                    "verify",
                    "-f",
                    allowed,
                    "-I",
                    owner,
                    "-n",
                    signingNamespace,
                    "-s",
                    `${acceptancePath}.sig`,
                ],
                { input: raw, stdio: ["pipe", "ignore", "ignore"] },
            );
        } catch {
            throw new Error("Missing or invalid owner acceptance signature.");
        }
    } finally {
        await rm(temporary, { recursive: true, force: true });
    }
}
