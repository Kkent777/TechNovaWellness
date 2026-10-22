# Testing website archive

Private archive created on 2026-10-22 for Tech Nova Wellness.

Source code: cached Monash main/REV commit `f59667e9f0034a62005a8e82f07ad2a3c65bdb8e`.
This is a fresh source snapshot without prior Git history. Automated tests, CI workflows, environment configuration, database credentials, logs, caches and dependency directories are excluded. Existing local uncommitted changes are outside this snapshot.

`testing-data/local-enquiries-sanitized.json` preserves three confirmed local test enquiry records with synthetic names, emails, subjects and messages. It contains no account passwords or authentication tokens. It is a sanitized demonstration dataset, not an exact database backup.

Do not automatically import this dataset into UAT or REV. On an isolated disposable database with the application migrations applied, inspect the JSON and insert the records through the Enquiries ORM after removing IDs; validate status against the installed application version. Do not reuse administrator IDs from another environment.

This archive does not yet include UAT or REV runtime data: hosted access and record classification must be verified separately. A Git branch alone cannot capture a live database.

Local cleanup preserved all products, CMS content and administrator accounts, and retained the customer without confirmed test markers.
