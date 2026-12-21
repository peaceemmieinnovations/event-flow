# Soirra gaps built (21 Dec 2026)

## TBM Events (Nigeria) comparison — sources checked 21 Dec 2026
- Discovery + QR ticketing in one platform; attendee management in one place (African Tech Journal).
- Crypto payments for global accessibility (TBM LinkedIn post).
- Mobility, security and full event-management services beyond ticketing; 750+ events / 150+ organizers claimed (Punch).
- Mobile app: browse, book, digital tickets, reminders, organizer tools (Google Play).
- Fees not published; vary by event type/volume/partnership, deducted before settlement (Liners).
- Instant organizer payouts, blast email, real-time analytics claimed in a rebuild case study (Contra) — vendor claim, unverified.

| Area | TBM | Soirra now |
|---|---|---|
| Discovery | In-app feed, Nigeria | `/discover` search/city/category/date/price/format/trending + saved events, global |
| QR | QR access | Per-attendee QR, claim/transfer (old code dies), offline multi-device sync |
| Crypto | Yes | USDT/USDC/BTC/ETH charges vs configured treasury addresses + signed webhook confirm |
| Mobility/security/management | Services | Service requests (mobility/security/management/venue/staffing) with quote workflow |
| Management | Organizer tools, analytics | AI complete-event planner + tiers/promo/questions/approval/upsells/affiliates/integrations |
| Fees | Unpublished | Published 2.5% + ₦50/order capped ₦750, free events free |
| Payouts/refunds | Instant payouts claimed | Balance ledger, payout request + Paystack transfer, partial/full refunds via Paystack |
| Wallet/calendar | App tickets/reminders | ICS + Google Calendar + wallet pass payload (Apple/Google signing needs certs/issuer) |

Edge line: **TBM sells and manages the event. Soirra builds the whole event with AI, then sells, checks in offline, and pays out — with published fees.**

## Built
- Offline multi-device check-in: device registration (key shown once, hashed), hashed-token manifest, localStorage queue, idempotent sync (`client_uuid`), first-scan-wins.
- Wallet/calendar: `.ics`, Google Calendar link, wallet pass JSON.
- Tier inventory + sales windows, promo codes, custom questions (required enforced), organizer approval/rejection, upsells.
- Affiliates (code, % commission ledger), signed webhook integrations + delivery log.
- 21 currencies, payout balance/request/transfer, refunds (partial/full, tickets cancelled on full refund).
- Crypto charges + webhook confirmation; discovery + saved events; service requests.

## Config needed (server env only)
`PAYSTACK_SECRET_KEY`; `CRYPTO_*_ADDRESS`, `CRYPTO_*_RATE`, `CRYPTO_WEBHOOK_SECRET`;
`APPLE_WALLET_PASS_TYPE_ID/CERTIFICATE_PATH`; `GOOGLE_WALLET_ISSUER_ID`.
Without crypto addresses the endpoint refuses honestly; without wallet certs the pass payload is returned unsigned.
