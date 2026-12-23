# Further Confusion fork of Engelsystem

This repository is Further Confusion's (FC) fork of
[engelsystem/engelsystem](https://github.com/engelsystem/engelsystem). It tracks upstream
closely and carries a small set of FC changes on top.

## Branches

| Branch | What it is | Who changes it |
|---|---|---|
| `main` | Exact mirror of upstream `engelsystem/engelsystem` `main`. | Only the **Sync upstream** workflow. Locked by the `mirror-main` ruleset. |
| `fc/sync-upstream` | Working branch for bringing upstream into `fc/main`. Conflicts are resolved here. | The workflow, plus whoever resolves conflicts. |
| `fc/main` | **Default branch.** Upstream plus FC changes. Deployed on every push. | Pull requests with one approving review (`protect-main` ruleset). |

Rules of thumb:

- Never commit to `main`, and never open a pull request against it. FC work goes into
  `fc/main` via feature branches (`fc/<topic>` or any name) and pull requests.
- Changes that would also be useful upstream should be offered to
  [engelsystem/engelsystem](https://github.com/engelsystem/engelsystem) as well. Fewer FC-only
  changes means fewer conflicts on every sync.
- Prefer new files over edits to upstream files where possible (like this README), for the
  same reason.

## ConCat login

Register an OAuth 2.0 authorization code client in ConCat with the exact redirect
URI `${APP_URL}/oauth/concat`, omitting any trailing slash from `APP_URL` before
appending the callback path. Grant the client the `pii:basic` and `con:read` scopes.
The resource endpoint must return a stable user `id` and can provide `username`,
`firstName` and `lastName` to prefill the registration form.

Set these environment variables on the web container.

| Variable | Value |
| --- | --- |
| `APP_URL` | Public Engelsystem HTTPS base URL, including any subpath |
| `OAUTH_CLIENT_ID` | ConCat client ID |
| `OAUTH_CLIENT_SECRET` | ConCat client secret, injected from the deployment secret store |
| `OAUTH_URL_AUTHORIZE` | ConCat HTTPS authorization endpoint |
| `OAUTH_URL_ACCESS_TOKEN` | ConCat HTTPS token endpoint |
| `OAUTH_URL_RESOURCE` | ConCat HTTPS user information endpoint |
| `ENABLE_PASSWORD` | Set to `false` to hide the password login fields and require ConCat authentication before guest registration |
| `REGISTRATION_ENABLED` | Set to `true` to allow first-time ConCat registration, or `false` to pause guest registration |

For the standard Compose setup, put `APP_URL` and the OAuth values in
`docker/deployment.env`. The default ConCat provider is available only when
`OAUTH_URL_AUTHORIZE` is set.

Run `php bin/migrate` against the new database before serving requests. Keep the
Guest group's `register` privilege so first-time ConCat users can complete the
local registration form while registration is enabled. Users with an existing
ConCat link can sign in while registration is paused. The web container needs
HTTPS access to the token and user information endpoints and must preserve the
login session across the callback.

After signing in to ConCat for the first time, a volunteer completes the local
registration form, including a contact email. Engelsystem creates a standard
volunteer account without a local password and stores the ConCat ID for future
logins. Registration returns the volunteer to ConCat to complete sign-in.

## Updating to the latest upstream Engelsystem

The [Sync upstream](.github/workflows/sync-upstream.yml) workflow runs every Monday, and can
be started any time from **Actions → Sync upstream → Run workflow**. Each run:

1. Fast-forwards `main` to upstream `main`. If that is impossible (someone committed to
   `main`, or upstream rewrote history), the run fails and nothing else happens; see
   [Troubleshooting](#troubleshooting).
2. If `fc/main` already contains everything on `main`, stops: nothing to do.
3. Otherwise points `fc/sync-upstream` at the new `main` and opens a pull request
   **"Merge upstream engelsystem into fc/main"** (`fc/sync-upstream` → `fc/main`), or leaves
   the existing one open. The pull request picks up the new commits by itself.

What you do with that pull request:

1. **Read what changed.** Check the commit list and the upstream
   [releases](https://github.com/engelsystem/engelsystem/releases) and commits for database
   migrations, new configuration options, removed features, and PHP or Node version changes.
2. **If GitHub reports conflicts, resolve them on `fc/sync-upstream`, never on `main`.**
   - In the browser, use **Resolve conflicts** on the pull request, for small conflicts.
     This commits a merge of `fc/main` into `fc/sync-upstream`.
   - Or locally:

     ```bash
     git fetch origin
     git switch fc/sync-upstream        # first time: git switch -c fc/sync-upstream --track origin/fc/sync-upstream
     git merge origin/fc/main           # conflicts appear here; keep the FC behaviour plus upstream's changes
     # fix the files, run the tests (see DEVELOPMENT.md), then
     git add -A && git commit
     git push origin fc/sync-upstream
     ```

   While `fc/sync-upstream` holds such unmerged commits, later workflow runs leave the branch
   alone. Newer upstream commits get proposed on the first run after this pull request is
   merged.
3. **Test it.** Build the image (`docker build -f docker/Dockerfile .`) or use the dev setup
   in [DEVELOPMENT.md](DEVELOPMENT.md), run `bin/migrate`, and check the FC features (Concat
   login and anything else listed in this README).
4. **Get one approving review, then merge with "Create a merge commit".** Don't squash or
   rebase. A merge commit keeps `fc/main` sharing history with upstream, so the next sync only
   carries the new commits instead of re-conflicting on old ones.
5. **Watch the deploy.** Merging pushes to `fc/main`, which starts
   [Deploy to Amazon ECS](.github/workflows/deploy.yml). If the upstream update contains
   database migrations, make sure they are run (`bin/migrate`) and take a database backup
   before you merge.

To sync right away instead of waiting for Monday, run the workflow by hand as described
above.

## Troubleshooting

- **"main has diverged from upstream and cannot be fast-forwarded".** Something other than
  the workflow changed `main`, or upstream force-pushed. Compare the two
  (`git fetch upstream && git log --oneline --left-right origin/main...upstream/main`). If
  `main` should simply match upstream again, an org admin temporarily adds themselves as a
  bypass actor on the `mirror-main` ruleset, resets `main` to `upstream/main`, and removes
  the bypass again.
- **The push to `main` is rejected.** The workflow pushes with a deploy key: the
  `MIRROR_DEPLOY_KEY` Actions secret holds its private half, and the `mirror-main` ruleset
  lets deploy keys bypass it. If the key was removed or rotated, generate a new one, add the
  public half under **Settings → Deploy keys** with write access, and store the private half
  in that secret.
- **No pull request appears although `main` moved.** Check that **Settings → Actions →
  General → Allow GitHub Actions to create and approve pull requests** is still enabled.

## Repository settings (for admins)

- Default branch: `fc/main`.
- Rulesets: `protect-main` (default branch: pull request plus one review, no force-push or
  deletion) and `mirror-main` (`main`: no updates, force-push or deletion; deploy keys may
  bypass).
- Actions secret: `MIRROR_DEPLOY_KEY`.

This repository is **public**. Keep credentials, infrastructure details and anything
personal out of issues, pull requests and files here. Secrets belong in the AWS parameter
store (see the infrastructure repository); internal notes belong in the FC wiki.
