import { execFileSync } from "node:child_process";
import { mkdtemp, readFile, rm } from "node:fs/promises";
import { tmpdir } from "node:os";
import { join } from "node:path";
import {
    provenanceFile,
    releaseArtifact,
    requireManifestMatch,
} from "./artifact.mjs";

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

export async function verifyTrustedRelease({
    manifest,
    runId,
    deploy,
    workersBranch,
}) {
    requireCleanReleaseSource(manifest.source, workersBranch);
    if (!/^[1-9]\d*$/.test(runId ?? ""))
        throw new Error(
            "Set THELEYRIA_RELEASE_RUN_ID to a successful Static foundation run on main.",
        );
    const run = api(`${endpoint}/actions/runs/${runId}`);
    const { jobs } = api(
        `${endpoint}/actions/runs/${runId}/attempts/${run.run_attempt}/jobs?per_page=100`,
    );
    requireTrustedRun(run, jobs, manifest.source.commit, runId, deploy);
    if (
        deploy &&
        api(`${endpoint}/branches/main`).commit.sha !== manifest.source.commit
    )
        throw new Error(
            "Remote deployment requires the current reviewed main commit.",
        );

    const directory = await mkdtemp(
        join(tmpdir(), "theleyria-release-manifest-"),
    );
    try {
        gh(
            "run",
            "download",
            runId,
            "--repo",
            `github.com/${repository}`,
            "--name",
            `${releaseArtifact}-${run.run_attempt}`,
            "--dir",
            directory,
        );
        const trusted = JSON.parse(
            await readFile(join(directory, provenanceFile), "utf8"),
        );
        requireManifestMatch(
            manifest,
            trusted,
            `the authenticated GitHub Actions run ${runId}, attempt ${run.run_attempt}`,
        );
    } finally {
        await rm(directory, { recursive: true, force: true });
    }
}
