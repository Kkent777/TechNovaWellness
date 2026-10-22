# Confirmed test-data cleanup — 22 October 2026

The user approved deleting only confirmed test business records and their dependencies while preserving formal products, CMS content and administrators.

| Environment | Test customers deleted | Orders deleted | Enquiries deleted | Reviews deleted | Feedback deleted |
| --- | ---: | ---: | ---: | ---: | ---: |
| UAT | 11 | 25 | 3 | 10 | 8 |
| REV | 7 | 11 | 3 | 0 | 0 |

Associated checkout records, addresses, order lines, order updates and customer recovery challenges were also removed. Three confirmed local test enquiries were removed separately.

Both hosted cleanups used database transactions and checked the approved selected-row fingerprints. Each exact recovery backup was read back before deletion. Every retained row was compared with its pre-cleanup value; all comparisons passed. A subsequent independent read-only scan found zero records matching the approved test classification. Each environment retained its 11 products, 19 CMS entries and one administrator. Local products and administrator/customer records were also preserved.

Classification used reserved test/example email domains or explicit test/demo/UAT labels in email local parts or names. Unmarked records were retained. This result does not classify an unmarked record as genuine or synthetic.

The private recovery backups remain only on the source cPanel server outside the webroot, in a directory with mode 700 and files with mode 600. They contain sensitive account hashes and original record values and are intentionally excluded from this repository. The testing-website branch holds only synthetic derivatives without original personal/free-text data or credentials. The main branch contains no business test dataset.

Monash Git connectivity recovered on continuation on 22 October 2026. Fresh authenticated ls-remote and fetch verified that main and REV both point to f59667e9f0034a62005a8e82f07ad2a3c65bdb8e, with identical tree 81429befd5c7fc07b78642dc6a05730c2868d241. The tracked-file and runtime-source audit found no deployed business test datasets, database backups, actual environment configuration or test customer/order/enquiry/review/feedback seeds. Formal catalogue/CMS seeds and isolated automated-test fixtures were retained. Business records lived in the already-cleaned hosted databases, so no Monash code change was required. UAT is a runtime deployment without a .git directory. No application code, environment settings, migrations or unrelated working-tree changes were altered.

Rollback requires the separately authorized private backup for the same source environment, a fresh checkpoint of any subsequent activity, an insertion-order/FK review, and conflict checks before restoring selected IDs. Rollback was not executed. The GitHub synthetic datasets are for isolated demonstrations and are not exact recovery backups.
