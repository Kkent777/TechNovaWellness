# Order management and customer tracking

This increment extends the existing paid-order views. Payment confirmation, amounts,
item snapshots and checkout delivery addresses remain immutable. Delivery progress is
maintained by an administrator; no carrier API or automatic logistics lookup is used.

## Application flow

- `/admin/orders`: search order/parcel number, customer email or recipient name;
  filter delivery status. Existing pagination remains limited to twenty orders.
- `/admin/orders/{id}`: view purchase snapshot and delivery history, then submit a
  delivery update through the CSRF-protected POST `/admin/orders/{id}/tracking`.
- `/orders` and `/orders/{id}`: customers can search and inspect only their own orders.
  Ownership is enforced in queries, including filtered results and direct detail URLs.
- New orders start Processing. Historical orders start Awaiting update because no
  prior shipping progress is known. Admins confirm Processing, then Shipped, then Delivered.
- Shipped and Delivered require a carrier and tracking number. Corrections while
  Processing/Shipped are recorded as new history entries. Delivered orders are locked.
- Updates use an optimistic version check. A stale form returns HTTP 409 and displays
  current saved details. Invalid fields/transitions return 422. History and current
  state are committed in one transaction; history failures roll back state changes.

## Database and release

Migration `20260928000000_AddOrderTracking` adds `fulfilment_status`, `carrier`,
`tracking_number`, `tracking_updated_at`, `tracking_version`, a status/date index,
and `order_updates` with order/admin foreign keys. No purchase records are removed.
There is no public API for editing or deleting history. Order identity and status
fields remain protected from general entity mass assignment.

Before deployment, back up the target environment and apply this migration
before reopening the updated application, and clear model caches. Do not copy DEV
configuration or data over REV. Rollback removes added structures only when history
is empty; with tracking history present it refuses rather than discarding that history.
Archive and assess live changes before any rollback.

Rollback combines tracking index/column removal in one `ALTER TABLE ... ALGORITHM=COPY`, rebuilding the order table to discard accumulated instant-column metadata. It removes the empty history table only after that succeeds. It can resume an older interrupted rollback with a missing empty history table/index or already removed tracking columns. This can require a table copy and temporary disk space; schedule authorized hosted rollback in maintenance mode. No new migration is added by this repair, and an ordinary forward deployment does not execute rollback.

If the older rollback already failed, inspect migration status and history first. For the verified empty-history partial state, finish rollback to `20260916000001`, then reapply migrations; a plain `migrate` will not rerun a version still marked up. Never use this procedure to replace missing operational history or force-drop nonempty management data.

## Verification

- `bin/test-commerce`: 160 tests, 1088 assertions.
- `composer cs-check`: 110 files passed.
- `composer audit --locked --no-interaction`: no known vulnerability advisories.
- Migration lifecycle test: legacy fallback, new-order default, purchase preservation,
  rollback refusal with history, and rollback/reapply before operational history.
- Integration tests: authentication/ownership, CSRF, invalid transitions/inputs,
  protected purchase fields, stale updates, transaction rollback and HTML escaping.
- Browser visual review: controller-rendered synthetic order pages, desktop and
  390px mobile viewport; customer page has no horizontal document overflow.
- Real CAPTCHA, hosted login and external payment/carrier services were not exercised.
