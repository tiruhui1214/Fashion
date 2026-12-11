# HIFIVE Changelog

Dates use Malaysia time. New entries should describe changes, affected files, verification, and deployment status.

## 2026-12-11 - Installation and user documentation

- Reorganised the guide by task and separated new installations from existing stores.
- Consolidated account, payment, catalogue and administration instructions. Moved developer-only ID checks to the migration guide.
- Recorded account and form updates covering Google linking, Malaysian phone inputs, password feedback, order tabs, shopping bag updates and upload controls.

## 2026-12-11 - Local alphanumeric ID preview

- Added entity key formatting and transactional allocation for 15 business tables.
- Run PHP CLI on database/migrations/20261211_id_preview.php with check, build or verify. The local-only build reads hifive_migration_test and creates hifive_id_preview once without overwriting existing databases.
- Verified 1,404 rows and 32 foreign keys locally. Use php tests/entity-keys.php --local-preview to test allocation with rollback.
- Added an opt-in local compatibility adapter for application reads, writes, transactional locks, recommendation data and chat history. Existing numeric URLs, sessions and payment metadata remain unchanged.
- Added tests/preview-workflows.php for rollback-only fixtures and concurrent row locks. Keep production and workers on the original schema.

## 2026-12-11 - Product and inventory workflow

- Preserve product search, pagination and entry context through editing and saving. Warn before leaving unsaved forms.
- Bind variants to the current product and validate sizes against its department. Block incompatible department changes.
- Keep saved details open, show gallery before New In and link eligible unpublished products to publication controls.

## 2026-12-11 - Admin inventory and content navigation

- Keep the product picker in standalone Inventory and flag models not featured in New In.
- Link Sign-in image under Website content, align campaign controls and target the selected homepage editor.

## 2026-12-11 - Password validation

- Share password rules across setup, registration, recovery, customer and admin forms with five live checks.
- Reject full account emails, common passwords, four identical characters and four ascending or descending digits. Existing sign-ins are unchanged.

## 2026-12-11 - New In model images

- Added a colour-specific transparent model uploader to Inventory, with checkerboard preview and server-side alpha checks.
- Separated the stocked model runway from the regular Fresh arrivals grid. See README for the migration and GD requirement.

## 2026-12-11 - Deployment test fixtures

- Updated valid new-password fixtures to match the current policy. Kept legacy passwords in sign-in and current-password fixtures.

## 2026-12-11 - Password policy and visibility

- Allowed optional digits and applied the revised password requirements when setting a password and added accessible password visibility buttons to password fields.

## 2026-12-11 - Payment confirmation layout

- Placed the copy action beside the order reference, simplified confirmation actions, and retained the test payment notice and receipt link.

## 2026-12-11 - Administrator account settings

- Added a responsive account settings page, authenticated password changes, and a server-operator recovery path from administrator sign-in.

## 2026-12-11 - AI rate limit handling

- Route straightforward catalogue searches locally and share a provider cooldown between chat and bag recommendations after HTTP 429. Preserve catalogue fallback and stock checks.

## 2026-12-11 - Customer account security

- Removed competing accordion animations, closed sibling sections when opening a new one, and styled account security actions as primary buttons.
- Enabled email-code password recovery from customer profiles and added live password requirements to sign-up, password reset and password change forms.
- Verified PHP and JavaScript syntax. Browser interaction and live email delivery remain unverified.

## 2026-12-11 - Bound AI recommendation requests

- Limited the catalogue context and conversation excerpts sent to the model to prevent oversized requests. Kept full local catalogue matching and fallback.

## 2026-12-11 - Review moderation layout

- Added rating and removed-review filters, displayed submission dates, and reorganised comments, photos, replies, and moderation actions.

## 2026-12-11 - Inventory toolbar

- Removed the inventory export shortcut, widened the product selector, and used the primary button style for gallery saves.

## 2026-12-11 - Catalogue card corner correction

- Removed the square corner override for catalogue, New In, and search product cards.

## 2026-12-11 - Inventory and product export fixes

- Fixed inventory CSV shortfall arithmetic, moved inventory export to the right, and added single-product and all-product exports to Products. Aligned admin sidebar icons with their labels.

## 2026-12-11 - Product image clipping and size guide

- Applied small-radius clipping to product card image links, homepage department images, and New In. Removed the three department shortcuts from the size guide.

## 2026-12-11 - Department image editor layout

- Separated department cards from their single image editor. Preserved current images and warned before switching with an unsaved file.

## 2026-12-11 - Admin back links

- Used a single-line text link for admin back navigation and removed the fixed-width order back button.

## 2026-12-11 - Admin navigation and export controls

- Kept Contact enquiries inside the Customers submenu after responsive navigation enhancement, aligned the brand mark with the header text, and shared the download icon across export controls.

## 2026-12-10 - Shopping bag during pending payment

- Restricted cart locks to reserved items while an existing payment is pending. Other bag items stay editable, and only one checkout can be pending at a time.

## 2026-12-10 - Order and inventory exports and customer workspace

- Added administrator CSV exports for orders and inventory. Separated the customer register from its profile, order, and address views.

## 2026-12-10 - Dashboard export menu motion

- Added a short export menu transition, keyboard dismissal, and reduced-motion support.

## 2026-12-10 - Dashboard disclosure controls

- Added sales data disclosure motion and a mobile disclosure for the recent orders table. Kept the View all shortcut available when closed.

## 2026-12-10 - Contact email link

- Opened the public contact address in Gmail web compose with the recipient prefilled.

## 2026-12-10 - Company Gmail and sold-out products

- Routed replies through the HIFIVE Gmail sign-in chooser. Aligned payment summary amounts with their labels and separated draft products from sold-out products.

## 2026-12-10 - Pending payment controls

- Added slide-to-resume for pending test checkout and removed the manual refresh control. Continued automatic payment status checks while the page is visible.

## 2026-12-10 - Table and sort control alignment

- Left-aligned amount columns in customer and admin tables and kept the current sort selection inside the animated menu.

## 2026-12-10 - Homepage management and company enquiry replies

- Tucked enquiries under Customers, limited reply sending to the configured HIFIVE Gmail account, and refined homepage banner rows, editor groups, and image previews.

## 2026-12-10 - Customer care Gmail

- Opened enquiry replies in Gmail with the HIFIVE customer care account requested and the recipient and reference prefilled.

## 2026-12-10 - Homepage overview and enquiry details

- Compacted the homepage management overview, moved banner editing behind Add/Edit, and grouped enquiry messages and processing controls. Added colour-coded enquiry statuses and aligned filter actions.

## 2026-12-10 - Catalogue controls and support navigation

- Tightened filter count spacing, standardized product photo corners at 12 px, and scoped help navigation to its current topic group. Grouped Contact enquiries under Customers.

## 2026-12-10 - Sold-out cards and model diagnostics

- Added sold-out labels to product cards and server-side model failure codes without logging credentials or response content.

## 2026-12-10 - Catalogue sort transitions

- Updated catalogue sorting without reloading the toolbar. Added the current sort label, keyboard dismissal, delayed skeletons, and browser history support.

## 2026-12-10 - Bag and checkout feedback

- Added free delivery progress, animated changed amounts, and refreshed checkout after editing the bag drawer. Improved payment slider contrast, admin return labels, and monetary column alignment.

## 2026-12-10 - Live homepage banner previews

- Added desktop and mobile banner previews that update from local image selections, title, button text, and alignment before saving.

## 2026-12-10 - Catalogue filter preview

- Added removable filter selections, live result counts, price sliders, and department-specific storefront sizes.

## 2026-12-10 - Compact cookie notice

- Replaced the cookie notice card with a short, bottom-centred bar. Retained the policy link and acknowledgement behaviour.

## 2026-12-10 - Product image frames

- Unified storefront product image frames with rounded corners and a light background across catalogue cards, homepage products, recommendations, and product galleries.

## 2026-12-10 - Contact channel layout

- Grouped public email, phone and WhatsApp links into consistent rows next to the enquiry form.

## 2026-12-10 - Account and report layout refinement

- Aligned order totals, reduced separators, grouped reviews, and simplified address editing. Kept account navigation for Wishlist opened from the profile. Split the information navigation into two groups and added readable order-status badges. Aligned Dashboard Export with its toolbar.

## 2026-12-10 - Account and storefront controls

- Aligned account panels, collapsed security forms, supplied store phone and WhatsApp defaults, and applied the shared 12 px button shape. Left-aligned the catalogue filter drawer.

## 2026-12-10 - Contact enquiries

- Added direct phone and optional WhatsApp links, an order-aware contact form, and a searchable admin inbox. Existing deployments require database/contact-enquiries.sql.

## 2026-12-10 - A4 test receipts

- Added printable test receipts to confirmed payments and order details. Receipts use saved order amounts and are available only to the owner of an eligible paid order.

## 2026-12-10 - Dashboard summary export

- Added an Export menu with CSV and a printable A4 summary using the selected dashboard period, a sales trend, current operations, and a test-sales label.

## 2026-12-10 - Storefront controls and dashboard export

- Nested the sign-in image under website content, set the checkout promotion input to white, centered the product save and assistant icons, and restored square purchase buttons. Simplified Dashboard Export and removed the duplicate Open orders link.

## 2026-12-10 - Admin table density

- Gave the promotions list more desktop width and stacked its editor at narrower sizes. Grouped row actions with wrapping and tightened the mobile cards for Products, Orders, and Promotions.

## 2026-12-10 - Shared primary button shape

- Applied the shared 12 px radius to authentication, account save, catalogue filter apply, and admin primary buttons. Git whitespace check passed. Browser verification and deployment are pending.

## 2026-12-10 - Admin selection and purchase buttons

- Applied current-row highlighting to customer, promotion, category, and order records when their edit or details view is active. Purchase buttons use the shared small-radius token. PHP syntax and whitespace checks passed locally.

## 2026-12-10 — Homepage department cards and sign-in image

- Added independent image uploads for the homepage department cards and the shared sign-in image. Existing images serve as defaults. Removed image controls from category management and retained existing category records and files. PHP syntax and Git whitespace checks passed. Browser upload verification and deployment are pending.

## 2026-12-10 - Storefront and dashboard copy

- Removed redundant storefront labels and shortened review, sign-up, recommendation, promotion, and brand settings guidance. Simplified dashboard text while retaining test-sales labels and metric definitions. PHP syntax and Git whitespace checks passed. Browser verification and deployment are pending.

## 2026-12-10 - First pass on storefront and admin copy

- Removed redundant labels and shortened guidance in New In, Search, Checkout, Order Details, and the admin image sections. Retained payment warnings and full order references. PHP and JavaScript syntax checked locally. Browser verification and deployment are pending.

## 2026-12-10 — Customer order list

- Show the full order reference and placement date below the product summary in My orders. Retain order status, total, and the existing order and payment actions. Updated the customer orders template and stylesheet. PHP syntax checked locally. Browser verification and deployment are pending.

## 2026-12-09 — Admin dashboard and table refinements

- Grouped dashboard metrics with subtle background colours. Paid test sales and new customer registrations show directional comparisons against the preceding interval of equal length when a percentage can be calculated and the value changed.
- Added staggered metric and chart entry, eased number counts, and left-to-right sales line drawing. The dashboard respects reduced-motion preferences.
- Capped the visible stock notification badge at 99+ while keeping the exact count in its accessible label. Retained the existing six status colours and text labels.
- Added sticky admin table headers, a sticky first column on wider screens, and alternating row backgrounds. Row actions remain visible for mouse, keyboard, and touch users.
- Added a funnel icon to the sales period filter and retained the dropdown indicator.
- PHP and JavaScript syntax checks passed. Browser verification and deployment are pending.

## 2026-12-09 — Shared design guidelines

- Documented HIFIVE's palette, typography, spacing, radii, and common components in [DESIGN.md](DESIGN.md).
- Shared the purchase button style across Product Details and New In, and aligned admin card spacing and radii.

## Historical summary — 20 November to 1 December 2026

This English summary condenses earlier development notes. Full batch details, file lists, and verification records are in [the original changelog at commit fd0a41b](https://github.com/tiruhui1214/Fashion/blob/fd0a41b503cb99f3f903f65723f712f3a0247c63/CHANGELOG.md).

- **20 November.** Added promotion management and order discount snapshots, checkout selection and stock handling, saved addresses, customer management, inventory variant controls, review moderation, outfit recommendations, and order/payment history. Fixed setup loops involving the installation marker and added schema readiness checks for existing databases. Moved the assistant into a floating storefront panel.
- **26 November.** Updated branding to HIFIVE, consolidated user documentation, prepared GitHub deployment, and integrated the supplied primary, brand, and favicon assets.
- **27 November.** Added the New In carousel and automatic rotation, refined cursor and slide direction, separated admin sign-in, improved account and review entry points, fixed stale assistant preferences, and introduced asynchronous wishlist updates and an account icon.
- **30 November.** Refined the editorial homepage, hero and navigation contrast, and admin image settings. Added responsive layouts, page transitions, shopping bag and filter drawers, shipping ticker, filled product photography and zoom, timed notifications, and simplified New In controls.
- **1 December.** Expanded help and privacy pages, added Stripe Sandbox checkout and updated its API parameters, fixed fallback UI flashing, and reorganised checkout, order confirmation, sign-in, and Our Story. Added address selection, catalogue search suggestions and cart variant editing. Improved multilingual recommendation intent, account-based chat history and drag behaviour. Refined responsive storefront and admin layouts, sidebar motion, filtering, confirmation dialogs, stock and order feedback, and main branch deployment.

## 2026-11-30 | React Bits MCP setup

- Added components.json with the @react-bits registry for component discovery.
- Registered the shadcn MCP server in this computer's Codex configuration; teammates must configure their own Codex client.
- No React runtime, components, or page animations installed. Restart Codex to load the server.
- Validation: parsed project JSON and Codex TOML; verified registry URL and server launch configuration. Live MCP connection must be checked after restart.

## 2026-11-30 | Hero navigation contrast

- Added a dark translucent, blurred homepage navigation background for readable white navigation and logo.
- White navigation background now appears near the end of the hero, with a 0.7-second colour transition; reverse scrolling restores the dark state.
- Recalculates on resize and respects reduced-motion preferences. Existing hero images and layout retained.
- Validation: JavaScript syntax and header scroll-state checks.

## 2026-11-30 | Feathered hero navigation gradient

- Replaced the rectangular translucent navigation fill and blur with a dark-to-transparent gradient extending 100px below the header.
- Gradient ignores pointer input and fades out when the white scrolled navigation appears; reduced-motion preferences retained.
- Validation: checked gradient, scrolled override and non-interactive pseudo-element rules.

## 2026-12-01 - Dashboard overview and visualisation(2026-12-01)
- Overview uses four summary cards, a sales trend chart, current fulfilment tasks, the latest five orders and the five lowest-stock variants. Existing HIFIVE fonts, palette, navigation and administrative editors are retained.
- Sales periods: last 7 days, last 30 days (default), year to date. Sales include Paid / Simulated paid test orders, excluding Cancelled, Expired and PaymentFailed. Payment date is used where available, with order date as a legacy fallback. Totals include the stored order total, including shipping/discount effects; this is not profit. No expenses, visitor counts, growth percentages or targets are fabricated.
- Sales chart uses server-aggregated records and fills missing dates with zero. Hover/focus/click and a touch-accessible range control explore individual dates; arrow keys and a collapsible data table provide alternatives. Empty periods show an honest no-data state.
- Current workload and stock alerts are current totals, independent of the sales period. Customers shows total customer accounts plus registrations during the selected period. Status and restock links open existing management pages.
- Charts and cards use restrained entry motion, with reduced-motion support. Date range changes work with partial admin navigation and do not require external chart libraries or image downloads. Dashboard does not alter database records or payment processing.


## 2026-12-01 - Reduced motion, destructive actions, and pagination

- Site animations respect reduced-motion preferences. Switching the preference at runtime finishes active Web Animations while keeping controls and feedback available.
- Destructive confirmations use dark red and separate the safe return action from confirmation. Cancel editing and close controls stay neutral.
- The catalogue shows 12 products per page. Admin product, inventory, customer, order, review, promotion, category, and homepage banner lists show 20 records per page.
- Pagination retains filters and sorting. A new catalogue sort or filter returns to page one. Invalid page numbers are corrected, and pages are recalculated after deletion.
- Checks used isolated data. This update added no schema changes, external dependencies, or live payments.

## 2026-12-01 - Navigation, authentication return and shopping state
- Normal customer sign-in still goes home; a sign-in required by a protected screen or shopping action returns to its validated internal destination. Registration/login switching preserves the customer return target. Admin authentication uses an administrator-validated target. External URLs, setup/API/auth loops and customer returns into admin screens are rejected.
- Product details and New In keep variant/colour/size/quantity (and product photograph where applicable) in per-tab sessionStorage for 30 minutes. Restored selections are checked against currently rendered stock and quantities are bounded; changed availability produces a review notice. Login never automatically repeats wishlist/cart/order/payment writes.
- Native browser page history is retained. Frontend history entries remember scroll position; admin pushState/popstate behaviour is kept. Catalogue product links include the originating filters/page, enabling Back to results as well as browser Back. Applied filters/sorts/pagination remain encoded in URLs.
- Logout clears this non-sensitive shopping UI state; cached pages from an older login state reload before being reused. Passwords, files, payment data and personal/address form drafts are not stored by this feature. Existing cart records and chat history stay server-side.
- Checkout remembers the selected saved-address ID and only restores an option rendered for the current account; new address text is not cached. Cart/payment/admin session-expiry links preserve the current screen as a return destination. Chat session-expiry feedback includes a sign-in link with the same return context. Missing/unavailable records still use existing ownership/stock checks. Full reloads or a new login can require selecting upload files again; no browser history mechanism bypasses server validation.

- Additional navigation checks: review sign-in returns to the product review anchor; admin order/detail, category/banner editing and customer-address returns retain their source list context.

- Login/register modes share a temporary history position; successful authentication replaces that gate, so Back does not reopen a completed login. Normal page links retain native history. Authentication uses one CSRF-checked request with no automatic retries; normal non-JS redirects remain available. Protected return destinations offer a public Continue browsing exit rather than redirecting guests in a loop.

## 2026-12-01 — Admin workspace and image entry points

- Grouped homepage/category banners/brand settings under Website content; renamed the stock entry Inventory.
- Linked product details to the same product's colours, images and stock, with consistent contextual navigation.
- Standardised admin cards, filters, form columns, upload fields and action spacing across desktop and mobile.
- Added local replacement-image previews that work after partial navigation; retained validation, stock handling, existing image data and reduced-motion behaviour.

## 2026-12-01 — Inline admin editors

- Replaced generic Add/Edit side drawers with adjacent list/editor columns; stacked editor first on narrow screens.
- Kept the dedicated product editor; placed variant, gallery and stock controls together.
- Removed generated floating Add buttons and aligned save controls within their forms.

## 2026-12-01 — Admin account menu and sidebar motion

- Replaced duplicate logout/view-store entries with a compact account dropdown.
- Kept logout confirmation, keyboard access, Escape and outside-click dismissal.
- Preserved multiple expanded sidebar groups during navigation; automatic expansion and manual collapse share smooth height motion and respect reduced motion.

## 2026-12-01 — Filter toolbar alignment

- Standardised top-level admin search/select toolbars, input widths and Search/Clear heights across pages.
- Aligned Add product with the desktop filter controls; used a deliberate stacked mobile layout.
- Preserved automatic product/banner selectors and inline list editors.

## 2026-12-02 — Authentication photography

- Replaced the shared sign-in/registration illustration with the supplied studio photograph. Preserved typography, overlay and responsive layout; centred the image crop.

## 2026-12-02 — Service section and footer hierarchy

- Added a warm grey homepage service section with three line icons, concise headings and supporting text.
- Changed the shared footer to charcoal with readable off-white text while preserving its link layout and underline interactions.
- Added restrained one-time service entry motion with reduced-motion support and a stacked mobile layout.

## 2026-12-02 — Light footer refinement

- Removed service icons and separators; centred three text-only promises with spacing between them.
- Used pale warm grey for services and warm white for the shared footer, with charcoal headings and readable grey supporting text.
- Preserved footer links, underline feedback, entry motion and mobile stacking.

- Swapped the two backgrounds: warm-white service section (#F7F6F2), pale warm-grey footer (#EAE7E1); layout and motion retained.

## 2026-12-02 — Google customer sign-in integration

- Added configurable Continue with Google on customer sign-in/register and explicit password-confirmed account linking in account details.
- Added an additive Google identity migration; retained existing password accounts and prevented automatic email-only merging or admin access through Google.
- Added state, nonce, PKCE, signed ID-token validation, one-use callback state, safe return destinations and session rotation.
- Added private auth configuration exclusions, deployment support and setup instructions. Live OAuth testing still requires the owner's Google credentials and redirect configuration; verification/recovery mail setup remains a separate pending step.

## 2026-12-02 — Gmail email verification and password recovery

- Added email-code verification before creating new email/password customers; preserved existing accounts and Google login.
- Added customer Forgot password → code verification → new password, one-use reset grants and invalidation of existing sessions.
- Added six-digit expiry/guess limits, resend cooldown, email/IP rate limits and generic account-recovery responses.
- Added encrypted email queue, CLI-only Gmail SMTP worker, additive migration, pinned PHPMailer 7.3.0 with license/source hashes and a private-config generator.
- Added responsive verification forms, paste/autofill input and resend countdown. Credentials, live migration, scheduler and real delivery still require owner setup; no live email is sent during tests.

## 2026-12-02 — Email setup diagnostics
- Added a CLI-only, read-only mail configuration check with masked PASS/FAIL output and environment-override hints; no credentials or raw errors are displayed.

## 2026-12-02 — Account UI, input validation and saved items

- Added Google's official logo to Continue with Google and consistent customer/admin auth photo geometry.
- Fixed notification header measurement when admin markup loads after the motion script.
- Added fixed +60 phone controls and canonical server-side storage across customer/admin/address forms.
- Unified new-password confirmation and stronger length rules, added admin-customer password confirmation and protected profile email changes.
- Made Google binding status and confirmed password recovery available from account details.
- Removed unrelated account sidebar from the standalone Wishlist page; retained async saved-item interactions.

## 2026-12-02 — Navigation text and editable detail photos

- Increased desktop navigation to 14 px without shrinking mobile drawer links.
- Added Edit photo to the product detail gallery, optional replacement uploads, product-bound validation and context-preserving saves/deletes.
- Corrected native file-button height/padding across customer and admin upload fields.

- Updated the footer to a restrained top-to-bottom warm-white/stone gradient, retaining the existing text, layout and link interactions.


Orders: add All / To pay / In progress / Completed / Cancelled categories with counts and pagination. Pending-payment bags remain visible read-only; existing payment and inventory guards are retained.


2026-12-04 — Add first-visit necessary-storage notice, semantic status badges, protected admin stock notification bell, single-category sidebar collapse, newest-first bag rows, debounced quantity saving, live stock warnings and idle refresh. Preserve checkout stock locks and pending-payment read-only bag.


2026-12-04 — Centre the cookie notice at the bottom; suppress it on its information page without recording acknowledgement. Extend status badges to catalogue, inventory, reviews, customer history and payment records; display readable payment-status labels.


2026-12-07 — Add Card + FPX support for new Stripe test orders after an additive database migration. Snapshot the allowed methods on each order so legacy pending retries stay card-only. Preserve payment verification, stock reservations, cancellation and idempotency. Update checkout wording and setup steps; courier integration unchanged.

## 2026-12-09 - Expanded demonstration catalogue

- Added 76 sample products across 19 categories: 28 Women, 24 Men, and 24 Kids. Verified 93 published products in the configured database.

## 2026-12-09 - Curated arrivals and shopping continuity

- Limited New In to 12 published selections, with up to 8 in the carousel. Administrators can curate the list after applying the SQL migration.
- Opened assistant recommendations on their available colour and size, and allowed customers to resume saved conversations.
- Added delayed loading placeholders for catalogue navigation and admin table reads, with static placeholders under reduced motion.

## 2026-12-09 - Product responses and payment schema checks

- Return HTTP 404 for unavailable products while preserving the storefront message.
- Normalise SQL line endings before comparing payment table definitions.

## 2026-12-09 - Customer interaction states

- Added shared customer control feedback, focus styling, selected states, and reduced-motion rules.
- Aligned chat panel motion and prevented search Escape from also dismissing the chat panel.

## 2026-12-10 - Kids navigation and compact product controls

- Added a Boys and Girls navigation disclosure, compacted product purchase controls, and switched the Style assistant launcher to an icon with a hover label.

## 2026-12-10 - Shopping bag drawer refinements

- Added a live bag count, compact item rows, horizontal recommendations, and a safer mobile checkout footer.

## 2026-12-10 - Consistent storefront corner radii

- Reused the shared 12px radius for customer form controls and shopping bag thumbnails across items and recommendations.

## 2026-12-10 - Payment confirmation and Kids navigation

- Refined verified payment confirmation, added reference copying and shopping links, and clarified the current Kids navigation selection.

## Full-application UI refinement

- Aligned storefront controls and functional page spacing, improved account order dates, and refined admin tables, forms, and sign-in styling.

- Moved shopping bag recommendation rendering off the selection response to avoid delaying checkout access.

## 2026-12-10 - Editorial product image alignment

- Fixed homepage product image frames to a 3:4 ratio and used square corners for catalogue, New In, and search product cards.

- Restored Kids as a direct navigation link and kept Boys and Girls in the catalogue filters.

## Customer password changes

- Added an authenticated password change form to Profile. Password recovery remains on the customer sign-in page.

## Dashboard navigation and report export

- Refined admin disclosure arrows and dashboard action alignment. Added an administrator-only CSV summary for the selected reporting period.

## Dashboard reference layout

- Reworked Overview into a segmented period toolbar, compact metric row, burgundy sales area chart, and aligned order and stock panels.

## Order and purchase interaction refinements

- Aligned monetary values, highlighted the active product and variant row, and displayed recorded order events in a vertical timeline.
- Added a reduced-motion-aware wishlist particle burst and an optional swipe shortcut for Stripe test checkout.

## Customer account layout refinement

- Grouped account content on subtle surfaces, separated rows with spacing, and replaced boxed sidebar focus with an underline.

## Product photography and catalogue controls

- Set product galleries to 3:4, squared primary commerce buttons, combined swipe and click checkout, and added grouped multi-select catalogue filters.

## Local ID regression checks and navigation

- Verified address and draft product create, edit and delete in Edge against the local preview. Verified sequence floors against source high-water marks.
- Moved the navigation transition opt-in into the document head. Eight address navigation attempts completed without transition aborts after the fix.
- Added database/ID-REHEARSAL.md. No hosted migration or deployment was performed.

## Staged ID migration rehearsal

- Added a CLI-only empty-target migration and shared verification engine. Preserved the fixed local preview entry point.
- Added explicit prefixed runtime selection and a completion marker. Existing configurations default to numeric IDs.
- Rehearsed local staging, workflow rollback and switching back to the numeric source. No remote cutover.
