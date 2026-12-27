# HIFIVE Changelog

This summary records significant features, fixes and maintenance changes. Dates follow the original notes and use Malaysia time. Small visual adjustments are grouped rather than listed individually.

Historical verification statements below come from the existing development records; they were not rerun during this documentation update. A recorded change does not, by itself, confirm deployment or a complete end-to-end test.

Detailed history: [original development log](https://github.com/tiruhui1214/Fashion/blob/7b11cc406179e101df73a71667a2c0662727f672/CHANGELOG.md) · [source snapshot](https://github.com/tiruhui1214/Fashion/tree/7b11cc406179e101df73a71667a2c0662727f672).

## Documentation update

- Put the hosted website entry point, customer steps and existing screenshots at the start of README.
- Corrected the AI configuration link in the code walkthrough.
- Consolidated repetitive visual-change entries and retained the verification limits below.

## 2026-12-15 — Catalogue, identifiers and orders

- Refined catalogue price labels and whole-ringgit filter bounds while retaining cents in stored prices.
- Added CSV support for prefixed product, variant and order IDs on the migrated schema; kept SKU and order reference fields.
- Added an optional migration for Boys/Girls prefixes on assigned Kids product names.
- Grouped customer order actions, payment details, receipts and contact links.

## 2026-12-13 — Product sizes, accounts and assistant queries

- Excluded incompatible variant sizes from cart options and recommendations, including validation at purchase entry points.
- Retained 8–72 character password validation while simplifying its help text.
- Refined account details and review-photo layouts.
- Added age-based Kids sizing guidance in English, Chinese and Malay, and retained the suggested size in follow-up searches.
- Improved conversational colour, size and Boys/Girls matching against the same in-stock variant.
- Corrected Kids recommendation fixtures and review assertions affected by HTML whitespace.

## 2026-12-11 — Account security, recommendations and administration

- Added administrator account settings, authenticated password changes and a server-operator recovery path.
- Added customer profile recovery entry points and live password guidance. PHP and JavaScript syntax checks were recorded; browser interaction and live mail delivery remained unverified for this change.
- Routed straightforward catalogue questions locally, bounded model context and shared a provider cooldown after HTTP 429 while preserving catalogue fallback and stock checks.
- Improved review filters and moderation layout, inventory/product exports, selected-record feedback and department-image editing.
- Consolidated shared image corners, navigation, form spacing and administration controls.
- Database ID migration and rollback procedures are documented separately. Local rehearsals are not production cutover approval; see [database migration and rollback](database/ID-REHEARSAL.md).

## 2026-12-10 — Checkout, reports, support and storefront

- Limited pending-payment cart locks to reserved variants, allowing unrelated items to remain editable while keeping one checkout pending at a time.
- Added pending-checkout resume controls and automatic payment-status checks.
- Added owner-restricted printable test receipts using saved order amounts.
- Added order/inventory CSV exports and period-based dashboard CSV and printable summaries.
- Added an order-aware customer contact form, phone/WhatsApp links and a searchable administrator inbox. Existing stores require the applicable contact-enquiry schema update.
- Added live homepage banner previews and configurable department/sign-in images while preserving existing records.
- Improved catalogue filtering and sorting feedback, selected filters, free-delivery progress, shopping bag layout and account navigation.
- Grouped repeated refinements to product imagery, buttons, tables, dashboard controls, cookie notices, support pages and mobile layouts. Browser/deployment verification was pending for several individual visual changes in the original notes.

## 2026-12-09 — Catalogue, arrivals and shared styles

- Expanded the demonstration catalogue; the original notes recorded 76 added sample products and 93 published products in the configured test database. These figures are historical, not a promise about the current hosted catalogue.
- Added curated New In selections and links from recommendations to the available colour and size.
- Returned HTTP 404 for unavailable products and normalised payment-schema comparisons.
- Improved dashboard metrics, notification counts, responsive tables and reduced-motion-aware interaction feedback.
- Documented shared colours, typography, spacing and components in [DESIGN.md](DESIGN.md).

## 2026-12-07 — Stripe test payment methods

- Added Card and FPX support for eligible new Stripe test orders after an additive migration.
- Stored allowed payment methods on each order so older pending orders retained their original methods.
- Preserved payment verification, inventory reservations, cancellation and idempotency. Account-specific payment availability still needs verification in the configured Stripe environment.

## 2026-12-04 — Orders, notifications and shopping bag

- Added order-status categories, counts and pagination.
- Added the necessary-storage notice, readable status badges and administrator stock notifications.
- Improved bag row ordering, quantity feedback, stock warnings and idle refresh while retaining pending-payment restrictions.

## 2026-12-02 — Customer authentication and recovery

- Added optional Google customer sign-in and password-confirmed account linking; matching email addresses alone do not merge accounts.
- Added an additive Google identity schema and retained existing password accounts and administrator sign-in.
- Added email-code registration verification and password recovery with expiry, resend/guess limits, recovery grants and session invalidation.
- Added an encrypted mail queue, CLI SMTP worker, configuration generator and read-only diagnostic.
- Added canonical +60 phone input, password confirmation and profile email-change protection.
- Owner-provided OAuth settings, private mail credentials, migrations, scheduling and actual inbox delivery require separate environment validation.

## 2026-12-01 — Payments and application workflow

- Added Stripe Sandbox checkout, address selection, cart variant editing and catalogue search suggestions.
- Expanded help/privacy pages and reorganised checkout, order confirmation and sign-in.
- Added recommendation intent improvements, account-based chat history and responsive storefront/administrator workflows.
- Consolidated administrator image/stock controls, inline editors, filters, contextual navigation and account menus.

## 2026-11-30 — Storefront presentation

- Refined the editorial homepage, hero/navigation contrast, image display, shopping bag/filter drawers, shipping ticker and notifications.
- Preserved keyboard feedback and reduced-motion handling.
- Added component-discovery configuration; this did not introduce a React runtime or a frontend build requirement.

## 2026-11-20 to 2026-11-27 — Initial feature development

- Added promotions, order discount snapshots, selected-item checkout, stock handling, addresses, customer administration, reviews, recommendations and payment history.
- Fixed installation-marker loops and added schema-readiness checks for existing databases.
- Updated branding to HIFIVE, consolidated setup documentation and prepared GitHub deployment.
- Added New In rotation, separate administrator sign-in, asynchronous saved items and improved account/review entry points.

## Other changes without a dated heading

The original log did not assign dates to these entries; no dates are inferred here.

- Added authenticated customer password changes, account layout refinements, order-event timelines and grouped catalogue filters.
- Added administrator editing of Kids collection assignments and optional Unisex schema support; included eligible Unisex products in Boys/Girls filters.
- Added homepage collection reveals, loading/submit feedback and a waiting indicator for the Style assistant, with reduced-motion handling.
- Moved shopping bag recommendations out of the selection response into the existing asynchronous request to reduce checkout-selection delays.

## Historical verification and outstanding work

| Area | What the existing notes record | What remains to verify |
|---|---|---|
| Source checks | An earlier UI pass recorded 37 existing PHP test scripts, template lint and whitespace checks passing. Later cart work recorded syntax checks, 8 recommendation-selection checks and 35 cart-edit checks. | These were historical runs, not a fresh regression run of the current tree. |
| Responsive pages | Catalogue, one product page and administrator sign-in had 18 viewport measurements without page-width overflow. A later administrator sweep recorded 36 landing-page measurements, plus a narrow Overview check. | Nested editors/reports, all routes, real touch gestures, role-denial checks and form submissions were not fully covered. |
| Populated cart and checkout | An earlier selection timed out. After moving recommendations out of that response, one local HTTP sample selected the item in 12.77 seconds; checkout returned HTTP 200 with RM129.90 subtotal and RM137.90 total. The test item was removed afterwards. | Intermittent latency, responsive populated-checkout behaviour, address/promotion interactions and complete order/payment submission were not established by that sample. |
| External integrations | OAuth, email and Stripe setup instructions exist. | Validate actual callbacks, mail delivery, payment events and scheduled workers in the intended test environment. |
| Database conversion | A local ID conversion rehearsal and staged CLI are documented. Numeric IDs remain the default. | Hosted permissions, production cutover, provider interactions and reversal after new writes remain unverified. |

Deleting an obsolete UI work log does not resolve its open test items. Keep this table current as checks are completed, and record the environment and evidence for future results.

## Maintenance notes

- Use [README](README.md) for the website, setup and optional integrations, and [the code walkthrough](docs/CODE-WALKTHROUGH.md) for the six-module mapping.
- Preserve private configuration, uploaded files and the installation marker when updating an existing store.
- Apply only the migrations required by the installed schema. Do not reinstall or overwrite an existing database to update documentation.

