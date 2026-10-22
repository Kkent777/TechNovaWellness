# Environment and promotion workflow

This project has three long-lived environments and their corresponding
deployment branches. They are the only branches that represent a live
environment.

| Environment | Deployment branch | Intended endpoint | Purpose |
| --- | --- | --- | --- |
| DEV | `DEV` | `https://dev.u26s2238.iedev.org` | Day-to-day development and debugging. |
| REV | `REV` | `https://review.u26s2238.iedev.org` | Stable build for mentor/team review. |
| UAT | `main` | `https://u26s2238.iedev.org` | Build approved for client/product-owner acceptance testing. |

The UAT endpoint was moved to the bare primary domain in the 14 September deployment; the old `uat` subdomain is obsolete. This document describes the intended lanes, not a live deployment status check.

## Promotion rules

1. All normal work is submitted to `DEV`. Feature branches, if used, are merged
   into `DEV`; they are not environments.
2. Developers test and debug on DEV first.
3. DEV is promoted to `REV` only after the project owner explicitly
   approves the promotion. There is no automatic DEV-to-REV deployment.
4. REV stays frozen while it is being reviewed. Fixes are made in DEV, tested,
   then promoted again only with approval.
5. REV is promoted to `main` only after a separate explicit approval.
   The `main` branch is the active UAT deployment branch. UAT is for acceptance
   testing, not public production release.

## Environment isolation

Each environment has its own code checkout, private `config/app_local.php`,
and database. Credentials and deploy tokens must never be committed, pasted in
issues, or displayed in documentation. Promotion is a reviewed Git operation;
it does not copy a database between environments.

## `main` is the UAT branch

`main` is the GitLab default branch and the active branch for the UAT environment.
It is not a frozen historical reference. There is no separate `UAT` branch. The
active workflow branches are `DEV`, `REV`, and `main`, representing DEV, REV, and
UAT respectively.
