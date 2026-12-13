<?php
if ($page === 'about' || ($_GET['topic'] ?? '') === 'about') {
    require __DIR__ . '/story.php';
    return;
}
$informationPages = ['delivery' => 'Delivery & returns', 'size' => 'Size guide', 'contact' => 'Contact & FAQ', 'order-help' => 'Order help', 'care' => 'Garment care', 'privacy' => 'Privacy Policy', 'terms' => 'Terms of Use', 'cookies' => 'Cookies & storage'];
$informationKey = $page === 'about' ? 'about' : (string) ($_GET['topic'] ?? 'contact');
if (!isset($informationPages[$informationKey])) {
    http_response_code(404); ?>
    <section class="container empty-state">
        <h1>Page not found.</h1><a href="<?= e(url('help', ['topic' => 'contact'])) ?>">Browse help topics</a>
    </section>
    <?php return;
}
$policyKeys = ['privacy', 'terms', 'cookies'];
$informationGroup = in_array($informationKey, $policyKeys, true)
    ? ['Privacy & terms' => $policyKeys]
    : ['Information' => ['delivery', 'size', 'contact', 'order-help', 'care']];
$informationLink = static fn($key) => $key === 'about' ? url('about') : url('help', ['topic' => $key]);
$contactEmail = trim(setting('contact_email', ''));
$contactPhone = trim(setting('contact_phone', '011-28821496'));
$emailUsable = filter_var($contactEmail, FILTER_VALIDATE_EMAIL) && !preg_match('/(?:@example\.(?:com|org|net)|\.(?:example|test|invalid|demo))$/i', $contactEmail);
if ($contactPhone === 'Demo contact — replace before use')
    $contactPhone = '011-28821496';
$phoneHref = preg_replace('/[^+0-9]/', '', $contactPhone);
$phoneUsable = (bool) preg_match('/^\+?[0-9]{7,15}$/D', $phoneHref);
?>
<section class="container information-page">
    <header class="information-heading">
        <h1><?= e($informationPages[$informationKey]) ?><span>.</span></h1>
    </header>
    <form class="information-mobile-nav" method="get" data-auto-filter><input type="hidden" name="page"
            value="help"><label>Browse information<select
                name="topic"><?php foreach ($informationGroup as $group => $keys): ?>
                    <optgroup label="<?= e($group) ?>"><?php foreach ($keys as $key): ?>
                            <option value="<?= e($key) ?>" <?= $key === $informationKey ? 'selected' : '' ?>>
                                <?= e($informationPages[$key]) ?></option><?php endforeach; ?>
                    </optgroup><?php endforeach; ?>
            </select></label><button class="btn btn-outline">Go</button></form>
    <div class="information-layout">
        <aside class="information-sidebar">
            <?php foreach ($informationGroup as $group => $keys): ?>
                <nav aria-label="<?= e($group) ?>">
                    <p><?= e($group) ?></p><?php foreach ($keys as $key): ?>
                        <a href="<?= e($informationLink($key)) ?>"
                            <?= $key === $informationKey ? 'aria-current="page"' : '' ?>><?= e($informationPages[$key]) ?></a>
                    <?php endforeach; ?>
                </nav>
            <?php endforeach; ?>
        </aside>
        <article class="information-content">
            <?php if ($informationKey === 'delivery'): ?>
                <div class="information-note">This website uses simulated checkout. The delivery and return terms below are
                    demonstration policies; no parcels or refunds are processed.</div>
                <h2>Delivery within Malaysia</h2>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Merchandise subtotal</th>
                                <th>Demo delivery fee</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>Below RM 200</td>
                                <td>RM 8</td>
                            </tr>
                            <tr>
                                <td>RM 200 or more</td>
                                <td>Complimentary</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <p>The delivery threshold uses the selected merchandise subtotal before promotion discounts. The final
                    amount appears at checkout. Indicative delivery time is 3–5 working days.</p>
                <h2>Before placing an order</h2>
                <ol>
                    <li>Choose the correct colour, size and quantity.</li>
                    <li>Confirm the recipient, phone number and complete delivery address.</li>
                    <li>Review selected items, delivery and any promotion discount.</li>
                </ol>
                <h2>Returns & exchanges</h2>
                <p>The demonstration policy allows unworn items with tags within 14 days. Contact the project team with the
                    order reference and item details to discuss a demo return scenario. This release has no automated
                    return, exchange or real refund workflow.</p>
                <h2>Cancelling a demo order</h2>
                <p>Local simulated orders can be cancelled while Confirmed or Processing and restore inventory once. Unpaid
                    Stripe checkouts can be closed from their payment page after provider verification; paid Stripe orders
                    have no cancellation/refund workflow in this release.</p><a class="text-link"
                    href="<?= e($informationLink('order-help')) ?>">Read order help ↗</a>
            <?php elseif ($informationKey === 'size'): ?>
                <p class="information-lead">Start with your measurements, then check the product.</p>
                <div class="measurement-guide"><svg viewBox="0 0 300 250" role="img"
                        aria-label="Measurement guide showing chest, waist and hips around a clothing silhouette">
                        <g fill="none" stroke="currentColor" stroke-width="1.5">
                            <path d="M125 25q25 18 50 0l40 30-24 38-17-14 9 133h-66l9-133-17 14-24-38z" />
                            <path d="M112 95h77M125 137h50M119 181h62" stroke-dasharray="4 4" />
                            <path d="M190 95h35M176 137h49M183 181h42" />
                        </g>
                        <g fill="currentColor" font-size="11"><text x="231" y="99">Chest</text><text x="231"
                                y="141">Waist</text><text x="231" y="185">Hips</text></g>
                    </svg>
                    <div>
                        <h2>How to measure</h2>
                        <p>Use a flexible tape, keep it level and measure without pulling it tight. Measure chest or bust at
                            the fullest point, waist at the natural waistline, and hips at the fullest part.</p>
                        <p>Product fit and fabric can vary. A letter size is not a guarantee of identical measurements
                            across different garments.</p>
                    </div>
                </div>
                <section id="women-size">
                    <h2>Women</h2>
                    <p>Illustrative body measurements in centimetres, retained for this academic demo. These are not
                        verified garment specifications.</p>
                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>Size</th>
                                    <th>Chest</th>
                                    <th>Waist</th>
                                    <th>Hips</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ([['XS', '80–84', '62–66', '86–90'], ['S', '85–89', '67–71', '91–95'], ['M', '90–94', '72–76', '96–100'], ['L', '95–101', '77–83', '101–107'], ['XL', '102–108', '84–90', '108–114']] as $row): ?>
                                    <tr><?php foreach ($row as $cell): ?>
                                            <td><?= e($cell) ?></td><?php endforeach; ?>
                                    </tr><?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
                <section id="men-size">
                    <h2>Men</h2>
                    <p>Measure chest and waist; for trousers, also measure inseam along the inside leg. Use the sizes
                        offered on the product page. Verified product-specific measurements for this department have not yet
                        been published.</p>
                </section>
                <section id="kids-size">
                    <h2>Kids</h2>
                    <p>Measure height, chest and waist. Age-based sizes are approximate; choose from the actual size labels
                        offered for that item. Verified product-specific measurements for this department have not yet been
                        published.</p>
                </section><a class="text-link" href="<?= e($informationLink('contact')) ?>">Ask about a product's fit ↗</a>
            <?php elseif ($informationKey === 'contact'): ?>
                <?php require __DIR__ . '/contact-form.php'; ?>
                <h2>Frequently asked questions</h2>
                <details>
                    <summary>Is checkout a real payment?</summary>
                    <p>No. Checkout uses either the local simulator or Stripe sandbox, depending on the deployment. Stripe
                        sandbox accepts test card details on its hosted page. No real money is collected.</p>
                </details>
                <details>
                    <summary>Where can I find my order?</summary>
                    <p>Sign in and open My orders. Select an order to see its reference, items, payment record and current
                        status.</p><a href="<?= e(url('orders')) ?>">Open My orders ↗</a>
                </details>
                <details>
                    <summary>How do I cancel an order?</summary>
                    <p>Unpaid Stripe checkouts can be closed from their payment page; reserved stock is released after
                        Stripe confirms closure. Paid Stripe orders do not support cancellation in this release. Local
                        simulated orders can be cancelled while Confirmed or Processing; stock is restored once.</p>
                </details>
                <details>
                    <summary>Why can I not leave a review?</summary>
                    <p>A completed order containing the product is required. You can edit or remove your own review;
                        administrators can hide inappropriate content.</p>
                </details>
                <details>
                    <summary>What does the style assistant use?</summary>
                    <p>It matches your preferences against available products. When AI is enabled, conversation and
                        catalogue information may be sent to a configured model provider.</p><a
                        href="<?= e($informationLink('privacy')) ?>#ai-data">Read the AI data explanation ↗</a>
                </details>
            <?php elseif ($informationKey === 'order-help'): ?>
                <ol class="information-steps">
                    <li><strong>Select your pieces.</strong> Only checked shopping-bag items proceed to checkout.</li>
                    <li><strong>Review delivery and totals.</strong> Choose a saved address or enter complete details; apply
                        a valid promotion if available.</li>
                    <li><strong>Complete test payment.</strong> In Stripe sandbox, an unpaid order reserves selected stock
                        before redirecting to Stripe. A verified payment confirms the order and removes only purchased bag
                        items. Expired or cancelled unpaid sessions release the reservation. In the local simulator,
                        approval immediately creates the order.</li>
                    <li><strong>Follow the order status.</strong> Open My orders for the latest recorded status.</li>
                </ol>
                <h2>What each status means</h2>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Status</th>
                                <th>Meaning</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><span class="badge order-help-status is-pending">To pay</span></td>
                                <td>Stripe test checkout is unpaid; selected stock is reserved.</td>
                            </tr>
                            <tr>
                                <td><span class="badge order-help-status is-closed">Expired</span> <span
                                        class="badge order-help-status is-closed">Payment failed</span></td>
                                <td>The unpaid checkout closed; reserved stock was released.</td>
                            </tr>
                            <tr>
                                <td><span class="badge order-help-status is-confirmed">Confirmed</span></td>
                                <td>Test payment verified or local demo payment accepted; order recorded.</td>
                            </tr>
                            <tr>
                                <td><span class="badge order-help-status is-pending">Processing</span></td>
                                <td>The administrator has moved the order into preparation.</td>
                            </tr>
                            <tr>
                                <td><span class="badge order-help-status is-confirmed">Shipped</span></td>
                                <td>The administrator has recorded demo dispatch; no live courier tracking is connected.
                                </td>
                            </tr>
                            <tr>
                                <td><span class="badge order-help-status is-completed">Completed</span></td>
                                <td>The administrator has completed the demo order. Purchased products become eligible for
                                    review.</td>
                            </tr>
                            <tr>
                                <td><span class="badge order-help-status is-closed">Cancelled</span></td>
                                <td>The order was cancelled and stock restored once. This is not a real refund.</td>
                            </tr>
                        </tbody>
                    </table>
                </div><a class="btn" href="<?= e(url('orders')) ?>">View my orders ↗</a>
            <?php elseif ($informationKey === 'care'): ?>
                <p class="information-lead">Care starts with the garment label.</p>
                <h2>Before washing</h2>
                <p>Read the care label and the product's Materials & care section. Check whether the garment requires
                    machine washing, hand washing or specialist care; do not assume one method suits every item.</p>
                <h2>Separate and protect</h2>
                <p>Sort colours, fasten closures and handle delicate fabric gently. Follow the label's temperature and
                    detergent guidance.</p>
                <h2>Drying & finishing</h2>
                <p>Use the drying and ironing method stated on the label. Reshape and store garments appropriately; avoid
                    applying heat when the label does not permit it.</p>
                <h2>Need item-specific guidance?</h2>
                <p>Open the product details for its listed material and care instructions, or contact the project team with
                    the product name.</p><a class="text-link" href="<?= e($informationLink('contact')) ?>">Contact & FAQ ↗</a>
            <?php elseif ($informationKey === 'privacy'): ?>
                <p class="information-policy-date">Updated 1 December 2026</p>
                <h2>Information you provide</h2>
                <p>Accounts contain your name, email, password hash and optional phone number. Saved addresses contain
                    recipient and delivery details. Shopping-bag items, saved products, orders, test-payment records and
                    reviews support the store's features. Use demonstration details when testing.</p>
                <h2>Why it is used</h2>
                <p>Contact enquiries store the name, reply email, topic, message and any linked order reference so
                    authorised administrators can respond. These records support sign-in, product selection, simulated
                    checkout, order history, review eligibility and store administration. Authorised administrators can
                    access customer and order information through the management interface.</p>
                <h2>Storage and access</h2>
                <p>Records are stored in the site's configured database. Passwords are stored as one-way hashes. Hosting and
                    any configured third-party model service have their own data-handling practices. This release does not
                    define an automatic database deletion schedule; the project maintainer manages retention and removal.
                </p>
                <h2>Stripe sandbox checkout</h2>
                <p>When enabled, order reference, total and currency are sent to Stripe to create a hosted test checkout.
                    Stripe receives the test details entered on its page. This application stores checkout-session and
                    payment references, status and order records; it does not store card numbers or CVC. Use only test
                    cards. Stripe has its own privacy and storage practices.</p>
                <h2 id="ai-data">Style assistant & AI</h2>
                <p>When account history is enabled, chat conversations and preferences are saved in the configured database
                    and linked to your account, with a working copy in the server session. Restarting archives the current
                    conversation; it does not delete it. You can view your saved history after signing in, including on
                    another device. If the history table is unavailable, chat is session-only and the restart confirmation
                    explains this. When AI recommendations are enabled, the latest message, recent conversation, preferences
                    and candidate product information are sent to the model endpoint selected by the maintainer. Text you
                    type into chat is part of that request, so keep passwords, card details and other sensitive information
                    out of it.</p>
                <p>Model-provider identity and its retention terms depend on the deployment configuration. Ask the project
                    maintainer for the active provider and its policy before sharing information you consider private.
                    Catalogue-rule recommendations remain available when AI is disabled or unavailable.</p>
                <h2>Updating or requesting removal of information</h2>
                <p>You can edit account details and saved addresses, manage saved products, and edit or remove your own
                    reviews. For account-access, correction or removal requests beyond these controls, use the team's
                    published contact details. Requests require manual review; this site does not provide an automatic
                    account-data export or deletion button. Order history may need to remain linked to preserve the
                    demonstration records.</p><a class="text-link" href="<?= e($informationLink('contact')) ?>">Contact the
                    project team ↗</a>
                <h2>Cookies & browser storage</h2>
                <p>See the Cookies & storage page for functional session and chat-window storage.</p><a class="text-link"
                    href="<?= e($informationLink('cookies')) ?>">Cookies & storage ↗</a>
            <?php elseif ($informationKey === 'terms'): ?>
                <p class="information-policy-date">Updated 1 December 2026</p>
                <h2>Demonstration scope</h2>
                <p>HIFIVE is a student project, not a live retail checkout. Prices, delivery estimates, returns and payment
                    results are demonstration information. No payment is collected, parcel dispatched or real refund issued
                    through this website.</p>
                <h2>Your account</h2>
                <p>Keep account credentials private and use demonstration contact details for testing. Customer registration
                    does not create administrator privileges. Contact the maintainer if you lose access.</p>
                <h2>Products & simulated orders</h2>
                <p>Availability depends on active product variants and recorded stock. The server rechecks stock, selection,
                    prices and promotions at checkout. Images and fit information may be illustrative; the listed size
                    options and material information apply to each product record.</p>
                <h2>Reviews & acceptable use</h2>
                <p>Reviews require a completed demo purchase. Submit relevant content and avoid personal information,
                    harassment or unlawful material. Administrators can hide inappropriate reviews. Do not attempt to access
                    another customer's account, orders or private information.</p>
                <h2>Cancellation & support</h2>
                <p>Local simulated orders support cancellation at the stated order states. Stripe sandbox permits closing
                    unpaid checkouts after verification and releasing reserved stock; paid Stripe orders have no
                    cancellation workflow. It does not initiate a financial refund. Delivery & returns and Order help
                    describe the current demonstration behaviour.</p>
                <h2>Updates</h2>
                <p>Features and demonstration content may change during development. Read the current Privacy Policy for
                    data handling and contact the project team with questions.</p><a class="text-link"
                    href="<?= e($informationLink('privacy')) ?>">Privacy Policy ↗</a>
            <?php elseif ($informationKey === 'cookies'): ?>
                <p class="information-policy-date">Updated 1 December 2026</p>
                <div class="table-wrap">
                    <table class="information-storage-table">
                        <thead>
                            <tr>
                                <th>Storage</th>
                                <th>Purpose</th>
                                <th>Where it lives</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>PHP session cookie</td>
                                <td>Connects your browser with sign-in, form protection and server-session state.</td>
                                <td>Browser cookie; related state on the server.</td>
                            </tr>
                            <tr>
                                <td>Chat-window sessionStorage</td>
                                <td>Remembers whether the assistant is open, its dragged position and compact-ball layout
                                    for this browser tab.</td>
                                <td>Browser tab storage.</td>
                            </tr>
                            <tr>
                                <td>Assistant session state</td>
                                <td>Working conversation, preferences and temporary recommendation cache; saved account
                                    history is stored separately in the database.</td>
                                <td>Server session.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <h2>Your controls</h2>
                <p>You can sign out, reset the assistant conversation, or use browser settings to clear cookies and site
                    storage. Clearing cookies signs you out; it does not delete account, order, review or saved chat-history
                    records in the database.</p>
                <h2>Optional services</h2>
                <p>This page describes the functional storage in the current interface. Any future analytics or advertising
                    integration should be documented here together with its actual choices. The first-visit notice explains
                    necessary storage and records acknowledgement in this browser for up to one year. It does not enable
                    analytics or advertising. There is no optional-cookie settings panel because no optional tracking is
                    configured in this release.</p><a class="text-link" href="<?= e($informationLink('privacy')) ?>">Read
                    Privacy Policy ↗</a>
            <?php endif; ?>
        </article>
    </div>
</section>