# Order delivery email

Shipping and delivery updates send to the current email of the active customer account that owns the order. Administrators cannot select a recipient. Email includes the order number, carrier, tracking number and the account-protected tracking page. Delivered messages also link to product reviews.

Configure the `orderStatus` mail profile in the target environment using a cPanel email account. Public configuration accepts `ORDER_EMAIL_SMTP_HOST`, `ORDER_EMAIL_SMTP_PORT` (default 465), `ORDER_EMAIL_SMTP_ENCRYPTION` (`ssl` for implicit TLS or `tls` for STARTTLS), `ORDER_EMAIL_SMTP_USERNAME`, `ORDER_EMAIL_SMTP_PASSWORD`, and `ORDER_EMAIL_FROM`. Use the outgoing settings from cPanel **Email Accounts → Connect Devices**. Keep credentials in the environment's existing protected configuration; do not commit or copy them between environments. `App.fullBaseUrl` must identify the trusted HTTPS website.

If the dedicated order transport is unconfigured, order messages can reuse this environment's existing `passwordReset` SMTP transport and sender. This happens in memory; it does not copy or rewrite credentials or change password recovery. Any configured CC/BCC recipients are cleared. A dedicated order host takes precedence. Without either delivering profile, DebugTransport never records an email as sent.

Apply `20261012000000_AddOrderNotificationDelivery.php` through the approved deployment/migration workflow. It adds delivery bookkeeping to order history; historical updates do not generate email. This task applies the migration only in disposable local test databases.

A delivery update commits before any SMTP request. Failed email does not undo the order update. **Manage tracking → Retry email** retries the latest unsent notification. Unchanged order saves and successful notification retries do not generate another email. Submission is serialized per order to prevent a later delivery update overtaking an earlier one.

A server timeout or interrupted process can leave the outcome unconfirmed. Ordinary retries remain blocked. After five minutes, the administrator must check the customer's inbox and explicitly acknowledge that resending may create a duplicate. SMTP cannot guarantee exactly-once delivery when its final reply is lost. “Email sent” records transport acceptance; it is not proof of inbox delivery.

Local tests use a simulated inbox and dummy data. Real cPanel authentication, server acceptance and recipient inbox delivery require the approved target environment and an observed test message. No real email or deployment has been verified by the local regression suite.
