---
name: merge-pr
description: Use this skill when the user wants to wait for a pull request's CI and merge it once it passes, then bring the local dev branch up to date. Triggers include phrases like "CI を watch してマージ", "CI が通ったらマージ", "通ったらマージして /sync-dev", "watch and merge", "merge when green". Takes an optional PR number (defaults to the PR of the current branch). Watches the checks, reruns failed jobs only when the failure is a transient infrastructure error (such as a package download timeout), merges with a merge commit and deletes the remote branch, then runs the sync-dev procedure and removes the merged local branch. Stops and reports instead of merging on any other failure.
version: 1.0.0
---

# merge-pr

Wait for a pull request's CI, merge it when every check passes, and bring the local `dev` branch up to date. Anything unexpected stops the procedure and is reported to the user; this skill never forces a merge.

## When to use

Invoke this skill when the user expresses any of the following intents:

- "CI を watch して、通ったらマージして", "CI が通ったらマージ", "マージして /sync-dev"
- "Watch CI and merge", "merge when green"
- Finishing a PR: waiting for its checks, merging it, and returning to an up-to-date `dev`

The user asking for this skill is the approval to merge **this** PR once its checks pass. It does not carry over to other PRs.

## Procedure

Run the steps below in order. Proceed to the next step only if the previous one succeeds.

### Step 1: Identify the pull request

Use the PR number from the request if one was given. Otherwise use the PR of the current branch.

```bash
gh pr view [<number>] --json number,state,isDraft,baseRefName,headRefName,url
```

Stop and report to the user if:

- No PR is found
- `state` is not `OPEN`
- `isDraft` is true
- `baseRefName` is not `dev` (PRs in this repository target `dev`; ask before merging anything else)

Save `number` as `PR` and `headRefName` as `BRANCH`.

### Step 2: Wait for the checks

Wait until no check is pending, ignoring checks that are not CI and may stay pending indefinitely:

- `Run pr agent on every pull request, respond to user comments`

Run the wait in the background (`run_in_background: true`) so it does not block the session, and continue when it finishes:

```bash
sleep 20
while gh pr checks "$PR" 2>/dev/null \
  | grep -v '^Run pr agent' \
  | grep -qP '\t(pending|queued|in_progress)\t'; do
  sleep 30
done
gh pr checks "$PR" 2>&1 | awk -F'\t' '{print $2}' | sort | uniq -c
gh pr checks "$PR" 2>&1 | grep -v -P '\tpass\t' || true
```

If `gh pr checks` reports no checks at all, stop and ask the user instead of merging.

Tell the user briefly that the checks are being watched, and what will happen when they finish.

### Step 3: Handle failures

If every check except the ignored ones is `pass`, go to Step 4.

Otherwise, inspect each failed job:

```bash
gh run view <run-id> --job <job-id> --log-failed | tail -60
```

(The run and job IDs are in the check's URL: `.../actions/runs/<run-id>/job/<job-id>`.)

- **Transient infrastructure failure**: the job failed before the project's own steps ran, because of a network or download error. Examples: `apt` failing to fetch a package ("Failed to fetch", "Connection failed", "Could not wait for server fd"), or a timeout while setting up a tool. Rerun only the failed jobs and go back to Step 2:

  ```bash
  gh run rerun <run-id> --failed
  ```

  Rerun at most **twice** per PR. If it still fails, stop and report.

- **Any other failure** (tests, PHPStan, coding style, build errors, and anything you cannot clearly classify): do **not** merge and do not rerun. Report the failing check, the relevant log excerpt and the likely cause to the user, and stop.

When reporting, say which jobs were rerun and why.

### Step 4: Merge

Check that the PR can still be merged, then merge with a merge commit and delete the remote branch:

```bash
gh pr view "$PR" --json mergeable,mergeStateStatus,state
gh pr merge "$PR" --merge --delete-branch
```

- If `mergeable` is `CONFLICTING`, or the merge fails, stop and report. Do not resolve conflicts, rebase or retry on your own.
- Never use `--admin`, `--squash`, `--rebase` or any option that bypasses branch protection.

`gh pr merge --delete-branch` also deletes the local branch and switches to `dev` when the local branch exists and is checked out.

### Step 5: Bring dev up to date

Follow the **sync-dev** skill (`.claude/skills/sync-dev/SKILL.md`): check that the working tree is clean, `git switch dev`, `git fetch origin --prune`, then `git merge --ff-only origin/dev`. Its stop conditions apply as they are (a dirty tree or a non-fast-forward stops and is reported).

### Step 6: Clean up the branch

Confirm that the branch is gone on both sides:

```bash
git ls-remote --heads origin "$BRANCH"   # must print nothing
git branch --list "$BRANCH"              # must print nothing
```

- If the remote branch still exists, delete it: `git push origin --delete "$BRANCH"`.
- If the local branch still exists, delete it with `git branch -d "$BRANCH"`. If `-d` refuses because the branch is not fully merged, stop and report; never use `-D`.
- Do not touch any other local branch.

### Step 7: Report

Report concisely:

- The merged PR (number and URL) and the merge commit at the tip of `dev`
- Whether any job was rerun, and why
- That the remote and local branches were deleted
- The remaining local branches (`git branch -vv`)

## Notes

- Merging is outward-facing and hard to undo. Merge only when every CI check has passed, and stop at the first sign of anything unexpected.
- Reruns are only for failures outside the project's code. A test or analysis failure is a real result, even if it looks flaky; report it instead of retrying.
- Never use force flags, `--admin`, `git branch -D` or `git reset --hard`.
