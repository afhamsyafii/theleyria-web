# Release governance

## Owner settings after merge

GitHub reports `afhamsyafii/theleyria-web` as private and `main` as unprotected. The branch-rules API responded HTTP 403 and identified GitHub Pro or public visibility as the requirement. For personal repositories, GitHub Free supports protected branches for public repositories. Private personal repositories require GitHub Pro. Private organisation repositories need an eligible Team or Enterprise plan. Keep the current private repository and use the zero-recurring-cost procedure below if the required protections are unavailable. Visibility and plan changes require the owner's separate decision. [GitHub protected branches](https://docs.github.com/en/repositories/configuring-branches-and-merges-in-your-repository/managing-protected-branches/about-protected-branches)

If protection is already available under the owner's approved plan and visibility:

1. Sign in as owner. Open `afhamsyafii/theleyria-web` → **Settings** → **Branches** → **Add classic branch protection rule**. Set the branch name pattern to `main`.
2. Select **Require a pull request before merging**. With an eligible independent reviewer, select **Require approvals**, set **1**, and enable **Dismiss stale pull request approvals when new commits are pushed**. If the owner is the only eligible reviewer, leave the approval count requirement off and retain mandatory pull requests. One required approval would block owner-authored PRs in that setup.
3. Select **Require status checks to pass before merging** and **Require branches to be up to date before merging**. After the new workflow has run, add the GitHub Actions check **verify**, shown in a PR as **Static foundation / verify**. Choose GitHub Actions as the expected source if offered. Keep **dependency-audit** visible. It is a separate mandatory remote release gate and can remain red during approved remediation merges.
4. Select **Require conversation resolution before merging** and **Do not allow bypassing the above settings**. Leave bypass lists empty and leave **Allow force pushes** and **Allow deletions** disabled. Save the rule.
5. Reload the rule. Open a documentation PR and check that **Static foundation / verify** runs. Confirm the merge button is blocked before the check passes, when the base is stale, or while a review conversation is unresolved. Confirm it also requires independent approval if configured. Verify GitHub reports protection with `gh api repos/afhamsyafii/theleyria-web/branches/main --jq .protected`. The saved rule supplies the direct-push, force-push and deletion controls without probing main destructively. [Managing a branch protection rule](https://docs.github.com/en/repositories/configuring-branches-and-merges-in-your-repository/managing-protected-branches/managing-a-branch-protection-rule)

## Private GitHub Free procedure

1. In **Settings → Collaborators**, review write access and retain only accounts the owner authorises. In **Settings → Actions → General**, verify GitHub Actions is enabled for the approved workflow and keep workflow permissions read-only by default. Review the account's included Actions minutes and artifact storage before enabling any spending. This workflow retains a small manifest for 14 days.
2. Use feature branches and PRs for every change. Review the diff, including changes to workflows, scripts, media and lockfiles. Resolve conversations, review any red audit, and merge only after the current PR's **Static foundation / verify** passes and the owner approves the change. Avoid direct pushes, force pushes and branch deletion through owner practice. GitHub Free on this private repository cannot enforce these merge controls.
3. In **Actions → Static foundation**, select the completed **main** push run for the exact merged commit. For separately approved production indexing, use **Run workflow**, choose `main` and select `production`. Review both jobs and retain the authenticated manifest or record its run ID, commit and digest. Use the owner-run release steps in the deployment guide. A green verification job with a red audit permits evidence inspection and blocks deployment.

## Deployment models

| Model | Assessment |
| --- | --- |
| Protected main with automatic Workers Builds | A qualified push can trigger a build independently of the hosted Actions result for that commit. Branch protection reduces unreviewed changes. The documented commit and branch variables convey identifiers, and do not establish successful CI or independent artifact integrity. |
| Protected release branch with automatic builds | A separate branch adds a promotion step and needs equivalent enforceable protection. The release would still need authenticated evidence for its exact commit and artifact. |
| Owner-authorised verified deployment | GitHub Actions builds and publishes evidence. The owner verifies an independently rebuilt artifact and authorises Wrangler locally. This meets the trust requirement on the existing free hosting model without a Git integration or Cloudflare credentials in GitHub. |

Cloudflare's Git integration supports private repositories when the GitHub app has repository access. Provisioning a Git connection is outside this model. Documented `WORKERS_CI_COMMIT_SHA` and `WORKERS_CI_BRANCH` are context hints. Consuming authenticated private Actions artifacts inside Workers Builds would require separately provisioning GitHub credentials and controlling when a build can proceed. Keep automatic deployment disconnected. [Build configuration](https://developers.cloudflare.com/workers/ci-cd/builds/configuration/) · [GitHub integration](https://developers.cloudflare.com/workers/ci-cd/builds/git-integration/github-integration/) · [Deployment guide](phase-06-deployment-guide.md)
