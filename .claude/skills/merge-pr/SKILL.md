---
name: merge-pr
description: Use this skill when the user wants to wait for a pull request's CI and merge it once it passes, then bring the local dev branch up to date. Triggers include phrases like "CI を watch してマージ", "CI が通ったらマージ", "通ったらマージして /sync-dev", "watch and merge", "merge when green". Takes an optional PR number (defaults to the PR of the current branch). Watches the checks of the current head commit, reruns failed jobs only when the failure is a transient infrastructure error (such as a package download timeout), merges that exact commit with a merge commit, deletes the head branch remotely and locally (never master or dev, never with force), then runs the sync-dev procedure. Stops and reports instead of merging on any other failure.
version: 1.1.0
---

# merge-pr

Wait for a pull request's CI, merge it when its checks pass, and bring the local `dev` branch up to date. Anything unexpected stops the procedure and is reported to the user; this skill never forces a merge or a deletion.

## When to use

Invoke this skill when the user expresses any of the following intents:

- "CI を watch して、通ったらマージして", "CI が通ったらマージ", "マージして /sync-dev"
- "Watch CI and merge", "merge when green"
- Finishing a PR: waiting for its checks, merging it, and returning to an up-to-date `dev`

The user asking for this skill is the approval to merge **this** PR once its checks pass. It does not carry over to other PRs.

## Rules that apply to every step

- **Write values literally.** Shell variables do not carry over between Bash tool calls, and the wait runs as its own background command. Put the actual PR number, branch name and commit SHA into each command. In the commands below, `<PR>`, `<BRANCH>` and `<SHA>` are placeholders for those values.
- **Protected branches.** Never delete `master` or `dev`, locally or remotely, whatever the PR says. If the head branch is `master` or `dev`, skip the branch cleanup entirely.
- **No force.** Never use `--admin`, `--squash`, `--rebase`, `git branch -D`, `git push --force` or `git reset --hard`.

## Procedure

Run the steps below in order. Proceed to the next step only if the previous one succeeds.

### Step 1: Identify the pull request

Use the PR number from the request if one was given. Otherwise use the PR of the current branch.

```bash
gh pr view [<PR>] --json number,url,state,isDraft,baseRefName,headRefName,headRefOid,isCrossRepository
```

Stop and report to the user if:

- No PR is found
- `state` is not `OPEN`
- `isDraft` is true
- `baseRefName` is not `dev` (PRs in this repository target `dev`; ask before merging anything else)

Note `number`, `headRefName` (the branch) and `isCrossRepository`. Branch cleanup (Step 6) applies only when `isCrossRepository` is false and the branch is neither `master` nor `dev`. A PR from a fork has a branch of the same name only in the fork; a branch of that name on `origin` is a different branch.

### Step 2: Wait for the checks

Wait until no check is pending, in the background (`run_in_background: true`), with an overall limit of 60 minutes. Checks that are not CI and may stay pending indefinitely are ignored:

- `Run pr agent on every pull request, respond to user comments`

```bash
deadline=$(( $(date +%s) + 3600 ))
sleep 20
while :; do
  if json=$(gh pr checks <PR> --json name,bucket 2>&1) || [ $? -eq 8 ]; then
    pending=$(printf '%s' "$json" | jq '[.[] | select(.name | startswith("Run pr agent") | not) | select(.bucket == "pending")] | length')
    [ "$pending" = 0 ] && break
  else
    echo "gh error (will retry): $json" >&2
  fi
  if [ "$(date +%s)" -ge "$deadline" ]; then echo TIMEOUT; break; fi
  sleep 30
done
gh pr checks <PR> --json name,bucket,link \
  | jq -r '.[] | select(.name | startswith("Run pr agent") | not) | [.bucket, .name, .link] | @tsv' | sort
gh pr view <PR> --json headRefOid -q .headRefOid
```

`gh pr checks` exits with 8 while checks are pending; any other non-zero exit is an error, which is retried until the deadline.

Tell the user briefly that the checks are being watched, and what will happen when they finish.

When the wait finishes, note the printed `headRefOid` as `<SHA>`: the commit whose checks were watched.

### Step 3: Judge the result

Look at the checks other than the ignored ones:

- **`TIMEOUT` was printed, or a check is still `pending`**: stop and report the checks that are still pending.
- **No `Build & Test` check at all**: stop and ask. The CI may not have started yet, or may have been skipped; do not merge without it.
- **Every check is `pass` or `skipping`, and at least one `Build & Test` check is `pass`**: go to Step 4. `skipping` means a job did not run (for example `[no php]` in a commit message).
- **A check is `cancel`**: stop and report.
- **A check is `fail`**: inspect each failed job.

  ```bash
  gh run view <run-id> --job <job-id> --log-failed | tail -60
  ```

  (The run and job IDs are in the check's link: `.../actions/runs/<run-id>/job/<job-id>`.)

  - **Transient infrastructure failure**: the job failed before the project's own steps ran, because of a network or download error. Examples: `apt` failing to fetch a package ("Failed to fetch", "Connection failed", "Could not wait for server fd"), or a timeout while setting up a tool. Rerun only the failed jobs and go back to Step 2:

    ```bash
    gh run rerun <run-id> --failed
    ```

    Rerun at most **twice** per PR. If it still fails, stop and report.

  - **Any other failure** (tests, PHPStan, coding style, build errors, and anything you cannot clearly classify): do **not** merge and do not rerun. Report the failing check, the relevant log excerpt and the likely cause to the user, and stop.

When reporting, say which jobs were rerun and why.

### Step 4: Merge the checked commit

Check that the PR can be merged:

```bash
gh pr view <PR> --json headRefOid,mergeable,mergeStateStatus,state
```

- If `headRefOid` differs from `<SHA>`, a new commit was pushed after the checks ran. Go back to Step 2.
- If `mergeable` is `UNKNOWN`, GitHub is still computing it. Wait about 10 seconds and check again, up to 5 times; then stop and report.
- `mergeStateStatus` must be `CLEAN`, or `UNSTABLE` when the only checks that are not `pass`/`skipping` are the ignored ones (the PR agent job stays pending and makes the state `UNSTABLE`). Check this with the same command as at the end of Step 2. Otherwise stop and report it (for example `DIRTY`, `BEHIND`, `BLOCKED`, or `UNSTABLE` because of another check). Do not resolve conflicts, rebase or update the branch on your own.

Then merge exactly the checked commit with a merge commit. Do **not** pass `--delete-branch`: it force-deletes the local branch, which can lose unpushed commits. The branches are deleted in Step 6.

```bash
gh pr merge <PR> --merge --match-head-commit <SHA>
```

If the merge fails, stop and report. Do not retry with other options.

### Step 5: Bring dev up to date

Follow the **sync-dev** skill (`.claude/skills/sync-dev/SKILL.md`): check that the working tree is clean, `git switch dev`, `git fetch origin --prune`, then `git merge --ff-only origin/dev`. Its stop conditions apply as they are (a dirty tree or a non-fast-forward stops and is reported).

### Step 6: Delete the merged branch

Skip this step, and say so in the report, if the PR is from a fork (`isCrossRepository` is true) or the branch is `master` or `dev`.

Otherwise:

1. **Remote**: delete the branch on `origin` if it still exists. The repository may already delete it automatically on merge.

   ```bash
   git ls-remote --heads origin <BRANCH>
   git push origin --delete <BRANCH>   # only if the line above printed something
   ```

2. **Local**: delete the branch if it exists, with `-d` only.

   ```bash
   git branch --list <BRANCH>
   git branch -d <BRANCH>               # only if the line above printed something
   ```

   If `-d` refuses because the branch has commits that are not merged, stop and report them (`git log --oneline origin/dev..<BRANCH>`). Never use `-D`.

Do not touch any other branch.

### Step 7: Report

Report concisely:

- The merged PR (number and URL), the merged commit `<SHA>` and the merge commit at the tip of `dev`
- Whether any job was rerun, and why
- Whether the remote and local branches were deleted, or why cleanup was skipped
- The remaining local branches (`git branch -vv`)

## Notes

- Merging is outward-facing and hard to undo. Merge only the commit whose checks passed, and stop at the first sign of anything unexpected.
- Reruns are only for failures outside the project's code. A test or analysis failure is a real result, even if it looks flaky; report it instead of retrying.
