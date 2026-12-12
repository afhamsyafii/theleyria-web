import { execFileSync } from "node:child_process";
import { mkdtemp, readFile, rm } from "node:fs/promises";
import { tmpdir } from "node:os";
import { join } from "node:path";
import { isDeepStrictEqual } from "node:util";
import {
    provenanceFile,
    releaseArtifact,
    requireManifestMatch,
} from "./artifact.mjs";

import {
    auditArtifact,
    exceptionRecord,
    maxExpiry,
    readExceptionEvidence,
    verifyOwnerAcceptance,
} from "./audit-exception.mjs";

const repository = "afhamsyafii/theleyria-web";
const endpoint = `repos/${repository}`;
const workflow = ".github/workflows/static-foundation.yml";

export function requireCleanReleaseSource(source, workersBranch) {
    if (!/^[a-f\d]{40}$/.test(source.commit) || source.dirty !== false)
        throw new Error(
            "Release verification requires a clean local Git checkout.",
        );
    if (workersBranch !== undefined && workersBranch !== "main")
        throw new Error(
            "Release verification requires the reviewed main branch.",
        );
}

export function requireTrustedRun(run, jobs, commit, requestedId, deploy) {
    if (
        String(run.id) !== requestedId ||
        !Number.isSafeInteger(run.run_attempt) ||
        run.run_attempt < 1 ||
        run.repository?.full_name !== repository ||
        run.head_repository?.full_name !== repository ||
        run.path !== workflow ||
        run.head_sha !== commit ||
        run.head_branch !== "main" ||
        !["push", "workflow_dispatch"].includes(run.event) ||
        run.status !== "completed"
    )
        throw new Error(
            "CI evidence must come from the completed Static foundation workflow for this exact main commit.",
        );

    const succeeded = (name) =>
        jobs.filter((job) => job.name === name && job.conclusion === "success")
            .length === 1;

    if (!succeeded("verify"))
        throw new Error("The trusted GitHub Actions verify job did not pass.");
    if (
        deploy &&
        (run.conclusion !== "success" || !succeeded("dependency-audit"))
    )
        throw new Error(
            "Remote deployment requires a successful dependency audit and workflow.",
        );
}

const gh = (...args) => execFileSync("gh", args, { encoding: "utf8" }).trim();
const api = (path) => JSON.parse(gh("api", "--hostname", "github.com", path));

export function requireExceptionJobs(run, jobs) {
    const audit = jobs.find(({ name }) => name === "dependency-audit");
    if (
        run.conclusion !== "failure" ||
        jobs.length !== 2 ||
        audit?.conclusion !== "failure" ||
        !Array.isArray(audit.steps) ||
        !["Capture npm audit evidence", "Upload npm audit evidence"].every(
            (name) =>
                audit.steps.filter(
                    (step) =>
                        step.name === name && step.conclusion === "success",
                ).length === 1,
        ) ||
        !isDeepStrictEqual(
            audit.steps
                .filter(({ conclusion }) => conclusion === "failure")
                .map(({ name }) => name),
            ["Enforce original npm audit exit"],
        ) ||
        audit.steps.some(
            ({ conclusion }) =>
                !["success", "skipped", "failure"].includes(conclusion),
        )
    )
        throw new Error(
            "Release exception requires successful evidence collection and only the original npm audit failure.",
        );
    const completed = jobs.map(({ completed_at }) => completed_at);
    if (
        !completed.every(
            (value) =>
                typeof value === "string" && Number.isFinite(Date.parse(value)),
        )
    )
        throw new Error(
            "GitHub Actions completion timestamps are missing or invalid.",
        );
    return new Date(Math.max(...completed.map(Date.parse)))
        .toISOString()
        .replace(".000Z", "Z");
}

export async function verifyTrustedRelease({
    manifest,
    runId,
    deploy,
    workersBranch,
    prepare = false,
    acceptancePath,
    publicKeyPath,
}) {
    requireCleanReleaseSource(manifest.source, workersBranch);
    if (!/^[1-9]\d*$/.test(runId ?? ""))
        throw new Error(
            "Set THELEYRIA_RELEASE_RUN_ID to the completed Static foundation run on main.",
        );
    const runPath = `${endpoint}/actions/runs/${runId}`;
    const run = api(runPath);
    const { jobs } = api(
        `${runPath}/attempts/${run.run_attempt}/jobs?per_page=100`,
    );
    const exceptionRequested =
        prepare || Boolean(acceptancePath || publicKeyPath);
    requireTrustedRun(
        run,
        jobs,
        manifest.source.commit,
        runId,
        deploy && !exceptionRequested,
    );
    const requireCurrentMain = () => {
        if (
            api(`${endpoint}/branches/main`).commit.sha !==
            manifest.source.commit
        )
            throw new Error(
                "Release authorisation requires the current reviewed main commit.",
            );
    };
    if (deploy || exceptionRequested) requireCurrentMain();
    const completed = exceptionRequested
        ? requireExceptionJobs(run, jobs)
        : undefined;

    const directory = await mkdtemp(
        join(tmpdir(), "theleyria-release-manifest-"),
    );
    const download = (name) =>
        gh(
            "run",
            "download",
            runId,
            "--repo",
            `github.com/${repository}`,
            "--name",
            `${name}-${run.run_attempt}`,
            "--dir",
            directory,
        );
    try {
        download(releaseArtifact);
        const raw = await readFile(join(directory, provenanceFile));
        requireManifestMatch(
            manifest,
            JSON.parse(raw),
            `the authenticated GitHub Actions run ${runId}, attempt ${run.run_attempt}`,
        );
        let approval;
        if (exceptionRequested) {
            download(auditArtifact);
            const audit = await readExceptionEvidence(directory, manifest, run);
            approval = exceptionRecord(manifest, raw, run, audit, completed);
            if (!prepare)
                await verifyOwnerAcceptance({
                    record: approval,
                    acceptancePath,
                    publicKeyPath,
                });
        }
        if (api(runPath).run_attempt !== run.run_attempt)
            throw new Error(
                "The hosted workflow attempt changed during verification.",
            );
        if (deploy || exceptionRequested) requireCurrentMain();
        if (prepare)
            return {
                ...approval,
                approvedAt: null,
                expiresAt: maxExpiry,
                rationale: "",
            };
        return {
            exception: exceptionRequested,
            auditPassed:
                run.conclusion === "success" &&
                jobs.some(
                    ({ name, conclusion }) =>
                        name === "dependency-audit" && conclusion === "success",
                ),
        };
    } finally {
        await rm(directory, { recursive: true, force: true });
    }
}
