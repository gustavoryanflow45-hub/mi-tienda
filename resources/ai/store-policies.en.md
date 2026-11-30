<!--
English version of the public policy text for the assistant
(GetStorePolicyTool). It is a translation of store-policies.es.md: the
Spanish pages on the site (resources/views/pages/policy.blade.php) are the
ones that are legally valid. Keep the same "## [topic] Title" sections as
the Spanish file (checked by tests/Feature/Assistant/SupportPolicyTextTest.php).
-->

## [orders] Orders and tracking

- An order is confirmed only when the payment gateway approves the charge. An unpaid order is a checkout that was not completed, and nothing is shipped for it.
- Once paid, the order moves through these steps: pending (the shop has not accepted it yet), confirmed (the shop accepted it), at the warehouse (the shop handed it to the guStore warehouse), on the way (dispatched) and delivered.
- The status and the date of each step can be checked at any time in "My orders", by opening the order. The customer also gets a notice on every status change.
- An order can include products from several shops; each shop prepares its own.

## [payments] Payments

- Prices are in US dollars and include Ecuador's VAT (IVA) where it applies. Before paying, the breakdown is shown: subtotal, shipping and taxes.
- Payments are processed by authorized gateways: PayPhone in Ecuador (card on PayPhone's page or balance in the PayPhone app) and Stripe in every other country. The gateway is chosen by country, and the checkout lets the customer switch to the other one.
- guStore does not store card numbers or security codes: they are typed directly into the gateway.
- A declined or pending payment creates no obligation to deliver. If the charge shows in the bank but the order is still unpaid, or there is a duplicate or unrecognized charge, the customer should write to support: these cases get priority.

## [shipping] Shipping and delivery

- Each shop sets the shipping cost for each product, and it is shown separately before paying.
- Paid orders go through the guStore warehouse, which dispatches and delivers them.
- Delivery times are estimates and depend on the shop and the destination. The actual progress is shown in the order's detail, in "My orders".
- If the order shows as dispatched and does not arrive within the stated time, the customer should write to support. If it is confirmed lost in transit, the customer is entitled to a reshipment or a full refund, shipping included.

## [returns] Returns, exchanges and refunds

- Customers have 30 calendar days from delivery to request a return. This does not replace the legal warranty under Ecuador's consumer protection law (Ley Orgánica de Defensa del Consumidor), which remains in force.
- The product must be returned unused, in the same condition, with its accessories, manuals, packaging, labels and seals, and with the order code. These conditions do not apply if it arrived defective, incomplete, damaged or different from what was bought.
- Not returnable unless defective: perishables, underwear and hygiene or personal-care items with the seal opened, made-to-measure or personalized products, and digital content, licenses or codes already delivered.
- How to request it: in "My orders", open the order and contact the shop with the order code, the product and the reason (with photos if it arrived damaged or wrong). The shop must reply within 48 business hours and say how and where to send it. Nothing should be sent before that confirmation.
- Return shipping: if the product arrived defective, damaged, incomplete or different, the shop pays it and the original shipping is also refunded. For a change of mind, the customer pays the return shipping and the original shipping is not refunded.
- Refund: within 10 business days after the shop receives and checks the product, to the same payment method (PayPhone or Stripe). How long it takes to show on the statement depends on the bank.
- Exchanges: another size, color or variant of the same product can be requested if it is in stock; if not, the purchase is refunded.
- If the shop does not reply in time or rejects a return that meets the policy, the customer should write to support: guStore steps in as mediator.

## [account] Your account

- A link to verify the email is sent when the account is created; it expires after 60 minutes, and a new one can be requested from the verification page.
- To recover the password, use "Forgot your password?" on the login page: a link arrives by email and expires after 60 minutes.
- The account email cannot be changed from the app; it is changed on the website.
- guStore never asks for the password, the card's security code or transfers to personal accounts. A message asking for that is not from guStore and should be reported to support.

## [wallet] Wallet

- The wallet holds a balance in the account. It is topped up with a crypto transfer (BEP20, TRC20 or ERC20 networks) attaching the receipt, and withdrawn to a bank account.
- Every top-up and every withdrawal stays pending until the guStore team reviews it. A withdrawal deducts the balance when requested; if it is rejected, the full amount comes back.
- Requests made from the app have a network fee, which the app shows before sending.
- The balance and the movement history are in "Wallet".

## [sellers] Selling on guStore

- Anyone can register a shop. The request is reviewed within up to 5 business days and may require an ID document, a tax ID (RUC) or other information. The decision arrives by email and in the dashboard.
- While the shop is pending or rejected, it cannot publish products or receive orders.
- Sales are paid to the shop once the order is paid and delivered: guStore deducts its commission and credits the net amount to the wallet, from where it is withdrawn. The commission is shown in the seller dashboard.

## [support] Contact and support

- About an order in progress (shipping, a product that arrived wrong, a return or an exchange), first write to the shop from the order's detail in "My orders".
- About the account or the platform (access, email verification, unrecognized charges, a shop approval or a shop that does not reply), write to guStore.
- Channels: the email soporte@gustore.com or the contact form on the site. Both reach the same team.
- Hours: Monday to Friday, 9:00 to 18:00 Ecuador time (UTC-5), except public holidays. Messages outside those hours are handled the next business day.
- First reply: general questions and unrecognized or duplicate charges, within 24 business hours; order complaints, the shop has 48 business hours and guStore steps in if it does not reply.
- To solve it faster: write from the account's email, with the order code, the product name, what happened and photos or screenshots if useful.
- Support does not negotiate prices with shops, does not advise on the technical use of products and does not cover purchases agreed outside guStore.
