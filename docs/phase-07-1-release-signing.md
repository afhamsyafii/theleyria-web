# Owner-controlled dependency exception

The green-audit route uses the same release commands and needs no signing key. The alternate route applies to one reviewed release with the three listed CSS What advisories, ending no later than `2027-01-12T00:00:00Z`. The owner independently authorises both the acceptance record and the actual Cloudflare deployment. [Dependency review](phase-07-1-dependency-risk-review.md)

## After an owner-approved merge

1. In **Actions → Static foundation**, open a completed push run for the current, reviewed `main` commit. Record its run ID and attempt. Check that **verify** succeeded and the manifest uploaded. The dependency job publishes the raw npm JSON, stderr, original exit status, installed dependency tree and run-bound metadata as `theleyria-npm-audit-<attempt>`. A failed audit remains red. Use a main-branch run. PR evidence cannot authorise a release.
2. In Linux or WSL on the owner-controlled release workstation, authenticate `gh` and follow the [deployment guide](phase-06-deployment-guide.md) through the clean checkout, pinned toolchain install, build, artifact check and dry run. Set `THELEYRIA_RELEASE_RUN_ID` to the reviewed run. Run `npm run release:verify` to compare the local manifest with the hosted manifest. Inspect the hosted audit files and advisory scope. If both jobs succeeded, proceed under the normal owner-approved deployment process.
3. For the reviewed audit failure, keep the checkout and tools fixed. Generate a release-specific unsigned record. The verifier first checks current main, the successful verification job, the precise audit failure, the full hosted release manifest and the reviewed audit evidence. In WSL, point to an owner-controlled Windows directory outside the repository:

   ```bash
   npm run --silent release:prepare > /mnt/c/Users/OWNER/.theleyria-release/acceptance.json
   ```

   Replace `OWNER` with your Windows username. A failed command can leave an empty output file. Check the command succeeded and review the record before signing. For a separately authorised indexable release, use the approved production mode for all build and verification commands, including `release:prepare`.

## Windows signing and independent key pinning

1. On the owner-controlled Windows machine, use OpenSSH `ssh-keygen` from PowerShell. Create a dedicated Ed25519 key with a strong passphrase, or use a separately managed owner Ed25519 signing key. Keep the private key in your restricted user directory or protected backup. Share only the public key. Keep the private key out of repositories, Actions artifacts and Cloudflare.

   ```powershell
   $release = Join-Path $env:USERPROFILE '.theleyria-release'
   New-Item -ItemType Directory -Force -Path $release | Out-Null
   $key = Join-Path $release 'owner-signing'
   ssh-keygen -t ed25519 -f $key -C 'TheLeyria release owner'
   ssh-keygen -lf "$key.pub" -E sha256
   ```

2. On the release workstation, independently copy the public key to an owner-controlled location outside the checkout (for example, `.theleyria-release/owner-trusted.pub`). Check its SHA-256 fingerprint against the fingerprint displayed by the original signing machine. Keep this trust file writable only by the owner. The verifier takes this independently pinned public key through `THELEYRIA_OWNER_PUBLIC_KEY`. The acceptance record and workflow artifacts have no authority to select the key.
3. Review `acceptance.json`. Confirm the repository, current main SHA, run ID and attempt, mode, advisory IDs, dependency versions and paths, configuration hashes, hosted manifest digest, site digest and raw npm report digest. Check the rationale against the actual SVG exposure and record your decision. Edit only `approvedAt`, `expiresAt` and `rationale` in a UTF-8 editor. Use UTC timestamps formatted `YYYY-MM-DDTHH:mm:ssZ`. Approval must be at or after evidence completion, and expiry must be later than approval and at most `2027-01-12T00:00:00Z`. Save the reviewed record outside the repository and sign its exact bytes:

   ```powershell
   $acceptance = Join-Path $release 'acceptance.json'
   ssh-keygen -Y sign -f $key -n theleyria-release $acceptance
   ```

4. To verify the signature locally in PowerShell, create a single-entry signer file from the independently pinned public key. Unlike a signature-only check, the release command also checks live run and current-main provenance, digests, exact advisory scope and UTC expiry.

   ```powershell
   $pinned = Join-Path $release 'owner-trusted.pub'
   ssh-keygen -lf $pinned -E sha256
   $public = (Get-Content -Raw $pinned).Trim() -split '\s+'
   $signers = Join-Path $release 'allowed_signers'
   Set-Content -Encoding ascii -Path $signers -Value "afhamsyafii ssh-ed25519 $($public[1])"
   $arguments = '-Y verify -f "{0}" -I afhamsyafii -n theleyria-release -s "{1}.sig"' -f $signers,$acceptance
   $result = Start-Process -FilePath ssh-keygen -ArgumentList $arguments -RedirectStandardInput $acceptance -NoNewWindow -Wait -PassThru
   if ($result.ExitCode -ne 0) { throw 'Invalid release signature' }
   ```

5. In the same WSL checkout, select the signed record and the pinned key, then run the read-only release check. The detached signature must sit next to the record with the `.sig` suffix.

   ```bash
   export THELEYRIA_RELEASE_ACCEPTANCE=/mnt/c/Users/OWNER/.theleyria-release/acceptance.json
   export THELEYRIA_OWNER_PUBLIC_KEY=/mnt/c/Users/OWNER/.theleyria-release/owner-trusted.pub
   npm run release:verify
   ```

   Continue only when the verifier reports **Owner-signed audit exception verified** and the owner separately authorises deployment. Keep the build directory exclusively under release-workstation control. [Manual Cloudflare release](phase-06-deployment-guide.md)

## Revocation and expiry

To revoke before expiry, remove the approval from all authorised release workstations and remove or replace the pinned public key there to invalidate any retained copies signed with that key. Remove the acceptance and key environment variables when using the green-audit path. The verifier rejects records at expiry. A rerun, changed commit, new vulnerability, changed severity or scope, changed reviewed lockfile or Astro SVG configuration, changed manifest, or changed release mode invalidates the signed record. There is no automatic renewal.
