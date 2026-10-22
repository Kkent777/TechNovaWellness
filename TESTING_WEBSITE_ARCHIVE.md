# Testing website archive

Private archive created on 2026-10-22 for Tech Nova Wellness.

Source code: freshly verified Monash main/REV commit `f59667e9f0034a62005a8e82f07ad2a3c65bdb8e`.
This is a fresh source snapshot without prior Git history. Automated tests, CI workflows, environment configuration, database credentials, logs, caches and dependency directories are excluded. Existing local uncommitted changes are outside this snapshot.

`testing-data/local-enquiries-sanitized.json` preserves three confirmed local test enquiry records with synthetic names, emails, subjects and messages. It contains no account passwords or authentication tokens. It is a sanitized demonstration dataset, not an exact database backup.

Do not automatically import this dataset into UAT or REV. On an isolated disposable database with the application migrations applied, inspect the JSON and insert the records through the Enquiries ORM after removing IDs; validate status against the installed application version. Do not reuse administrator IDs from another environment.

`testing-data/uat-sanitized.json` and `testing-data/rev-sanitized.json` contain synthetic derivatives of the confirmed hosted test records selected before cleanup. UAT: 11 customers, 25 orders, 34 order items, 24 checkout records, 7 addresses, 20 order updates, 10 reviews, 8 feedback records and 3 enquiries. REV: 7 customers, 11 orders, 14 order items, 11 checkout records, 5 addresses, 7 updates and 3 enquiries.

Hosted selection uses reserved test/example email domains or explicit test/demo/UAT labels in email local parts or names. Unmarked records remain outside this dataset. Original contact details and free text, passwords, recovery hashes, checkout URLs and provider payloads are omitted. Provider identifiers are replaced with synthetic archive identifiers. Account passwords must be created independently in an isolated demonstration environment; this is not a credential backup or an automated restore script.

Private exact recovery backups, when separately approved, stay only on their source server outside the webroot. They are never included here. Hosted cleanup completed with retained-row comparisons and independent zero-test-record scans; see [CLEANUP_STATUS.md](CLEANUP_STATUS.md). A Git branch alone cannot capture a live database.

Local cleanup preserved all products, CMS content and administrator accounts, and retained the customer without confirmed test markers.
