# Clean website source snapshot

This private personal repository preserves a runtime source snapshot of Tech Nova Wellness from Monash commit f59667e9f0034a62005a8e82f07ad2a3c65bdb8e.

The main branch has no business-record dataset or database backup. The testing-website branch separately contains synthetic demonstration records. Environment credentials, prior Git history, automated tests and CI workflows are excluded from these runtime snapshots. Existing local uncommitted changes are outside this snapshot.

Live UAT and REV databases are independent of Git. Their cleanup is verified separately; changing this branch cannot clear a hosted database.

Confirmed hosted test records were removed from UAT and REV with private backups and retained-row verification. See [CLEANUP_STATUS.md](CLEANUP_STATUS.md). Monash main and REV were subsequently verified at the same source commit, with no deployed business test-data artifacts.
