# Soirra edge — vs Selar, Eventbrite, Ticketmaster, DICE

Researched 21 Dec 2026 (published list prices, checked Oct–Dec 2026; verify before quoting publicly).

| Platform | Published pricing | Standout | Weakness Soirra attacks |
|---|---|---|---|
| Eventbrite | 3.7% + $1.79/ticket + 2.9% processing/order; free events free; Pro email from $15/mo | Discovery marketplace, AI event creation, embedded checkout | Fees stack at checkout; no built-in event planning (budget/vendors/timeline) |
| Ticketmaster / Universe | TM quote-based (venue contracts); Universe 2% + $0.59/ticket | Scale, verified resale, entry systems | Not self-serve for small organizers; opaque fees |
| DICE | 13% of face value all-in (3% charity); payout ~5 business days | All-in pricing, face-value waitlist/transfer, anti-scalping, fan discovery | Music-only, 8 markets, steepest fee |
| AI planners (Eventio, RSVP'd) | $16–$79/mo; $29 single event; RSVP'd $49/mo | Budget IQ, vendor CRM, timeline, contract flags | Planning only — no ticketing/check-in; another subscription |

Sources: kurums.com/event-ticketing-platforms-compared, umberlake.com/guides/events/best-box-office-companies,
eventio.ai/pricing, rsvpd.ai (accessed 21 Dec 2026).


## Selar (Tickets by Selar) — closest African competitor

Checked 21 Dec 2026 from Selar's own tickets page, help centre and comparison posts
(selar.com/tickets, help.selar.com, selar.com/blog/tickets-by-selar-vs-tix-africa).

| Area | Selar | Soirra today | Edge / gap |
|---|---|---|---|
| NGN fee | 4% + ₦50 per transaction, processing included, can push to buyer | Recommended 2.5% + ₦50 per order, capped ₦750; free events free | **Soirra cheaper at every price** (see table below) |
| USD fee | 7% + 50¢ per sale (published plan fee) | Multi-currency planner; gateway pricing to confirm | Gap until USD gateway live |
| Plans | Starter free; Pro ₦12,000/mo, Turbo ₦22,500, TurboPlus ₦50,000 for creator tools | Planner + ticketing included, no monthly plan needed to start | **Soirra: no subscription wall** |
| Event types | Online, offline, hybrid + masterclasses | In-person, online, hybrid plan formats; event page + tickets | Parity on format, Selar stronger masterclass hosting |
| Ticket tiers | Free/Regular/VIP/VVIP tiers, group bookings, discount codes | Break-even tiers in planner, group buy for self/others, each guest own QR | Selar ahead on real tier inventory + coupons — build next |
| Check-in | Mobile app, offline, multi-device, group check-in, on-ground support/wristbands | Web QR check-in per attendee, duplicate-scan protection, check-in plan | **Selar ahead: offline app** — Soirra priority build |
| Attendee extras | Apple/Google Wallet passes, calendar, meeting links, approval flow, custom checkout questions | Own ticket link, claim, face-value transfer with QR rotation | Selar ahead wallet/calendar/forms; **Soirra ahead transfer/claim** |
| Marketing | Affiliate network, upsells/cross-sells, Mailchimp/ConvertKit/Zapier/Pixel/GTM | AI flyer brief, social kit, email kit, marketing calendar in planner | Selar ahead distribution/integrations; **Soirra ahead done-for-you copy** |
| Planning | Event setup only — no budget/vendor/timeline planner | Complete AI event: concept, venue brief, budget, vendors, timeline, run sheet, check-in + analytics plan | **Soirra's clearest edge** |
| Currencies | 11 listed (NGN, USD, GBP, GHS, KES, ZAR, TZS, UGX, RWF, XOF, XAF) | NGN first via Paystack, planner multi-currency | Selar ahead — add gateways/currencies |
| Ecosystem | Courses, ebooks, memberships, bookings, physical products | Events only, deeper event operations | Selar broader; Soirra deeper for events |

### Fee maths (NGN, per order)

| Order | Selar 4% + ₦50 | Soirra recommended 2.5% + ₦50, cap ₦750 | Organizer saves |
|---|---:|---:|---:|
| ₦2,000 | ₦130 | ₦100 | ₦30 |
| ₦5,000 | ₦250 | ₦175 | ₦75 |
| ₦10,000 | ₦450 | ₦300 | ₦150 |
| ₦40,000 (4 × ₦10,000 group) | ₦1,650 | ₦750 cap | ₦900 |
| ₦50,000 | ₦2,050 | ₦750 cap | ₦1,300 |

Fee charged **once per order, not per ticket**, so group buying gets cheaper per guest —
the opposite of per-ticket platforms. Confirm against live Paystack cost before publishing;
small orders are near break-even and are the customer-acquisition price.

### How Soirra wins against Selar

**Selar sells the ticket. Soirra builds the whole event, then sells the ticket.**
Idea → complete plan → published event in one click, cheaper capped fee, every guest
with their own claimable/transferable QR, run sheet and analytics included, no monthly plan.

### Build next to close Selar gaps (in order)
1. Offline/multi-device check-in (PWA guest-list sync) + wallet passes + calendar add
2. Real ticket-tier inventory, promo codes, custom checkout questions, approval flow
3. Affiliate/ambassador links, upsells/add-ons, abandoned-checkout reminders
4. More currencies/gateways, payout dashboard, refunds
5. Pixel/GTM/Zapier/Mailchimp integrations

## Soirra positioning (recommended, Peace to confirm before publishing)

**Plan it. Price it. Sell it. Scan it. — one workspace, no stack of subscriptions.**

1. **AI planner included, not $49/mo extra**: budget split + tracking, vendor shortlist/CRM,
   timeline/tasks, break-even ticket tiers, marketing calendar + copy. Template engine always
   works free; Gemini → Groq → OpenRouter enhancement when keys are set server-side.
2. **Group tickets done right**: buy for yourself and/or others in one checkout; every attendee
   gets their own ticket, QR, email, claim and transfer. Face-value transfer rotates the QR
   (old code dies) — DICE-style anti-scalping without the 13%.
3. **All-in pricing**: one price shown, no checkout surprise stack.
4. **Recommended fee (decision needed)**: free events free; paid events 2.5% + ₦50/order,
   capped at ₦750, organizer absorbs or passes on — under Eventbrite's effective ~6.6% and DICE's 13%,
   above Universe's 2% + $0.59 to fund planner + support. Confirm with Paystack costs before launch.
5. **Organizer safety**: organizers see only their own events/attendees/payments; admins see all.
6. **Global, not Nigeria-limited**: multi-currency planner/checkout, Paystack first, more gateways later.

## Still to build for full edge
- Offline/multi-device check-in, wallet passes, calendar add (Selar parity)
- Ticket-tier inventory, promo codes, custom checkout questions, approval flow
- Affiliate links, upsells/add-ons, abandoned-checkout reminders, integrations
- Waitlist + face-value resale pool, reserved seating
- Organizer payout dashboard + refunds, more currencies/gateways
- Discovery/recommendations, vendor marketplace (planner shortlist → real quotes)
