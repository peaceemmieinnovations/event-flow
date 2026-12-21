# Soirra edge — vs Eventbrite, Ticketmaster, DICE

Researched 21 Dec 2026 (published list prices, checked Oct–Dec 2026; verify before quoting publicly).

| Platform | Published pricing | Standout | Weakness Soirra attacks |
|---|---|---|---|
| Eventbrite | 3.7% + $1.79/ticket + 2.9% processing/order; free events free; Pro email from $15/mo | Discovery marketplace, AI event creation, embedded checkout | Fees stack at checkout; no built-in event planning (budget/vendors/timeline) |
| Ticketmaster / Universe | TM quote-based (venue contracts); Universe 2% + $0.59/ticket | Scale, verified resale, entry systems | Not self-serve for small organizers; opaque fees |
| DICE | 13% of face value all-in (3% charity); payout ~5 business days | All-in pricing, face-value waitlist/transfer, anti-scalping, fan discovery | Music-only, 8 markets, steepest fee |
| AI planners (Eventio, RSVP'd) | $16–$79/mo; $29 single event; RSVP'd $49/mo | Budget IQ, vendor CRM, timeline, contract flags | Planning only — no ticketing/check-in; another subscription |

Sources: kurums.com/event-ticketing-platforms-compared, umberlake.com/guides/events/best-box-office-companies,
eventio.ai/pricing, rsvpd.ai (accessed 21 Dec 2026).

## Soirra positioning (recommended, Peace to confirm before publishing)

**Plan it. Price it. Sell it. Scan it. — one workspace, no stack of subscriptions.**

1. **AI planner included, not $49/mo extra**: budget split + tracking, vendor shortlist/CRM,
   timeline/tasks, break-even ticket tiers, marketing calendar + copy. Template engine always
   works free; Gemini → Groq → OpenRouter enhancement when keys are set server-side.
2. **Group tickets done right**: buy for yourself and/or others in one checkout; every attendee
   gets their own ticket, QR, email, claim and transfer. Face-value transfer rotates the QR
   (old code dies) — DICE-style anti-scalping without the 13%.
3. **All-in pricing**: one price shown, no checkout surprise stack.
4. **Recommended fee (decision needed)**: free events free; paid events 2.5% + ₦100/ticket,
   capped, organizer absorbs or passes on — under Eventbrite's effective ~6.6% and DICE's 13%,
   above Universe's 2% + $0.59 to fund planner + support. Confirm with Paystack costs before launch.
5. **Organizer safety**: organizers see only their own events/attendees/payments; admins see all.
6. **Global, not Nigeria-limited**: multi-currency planner/checkout, Paystack first, more gateways later.

## Still to build for full edge
- Waitlist + face-value resale pool when sold out
- Reserved seating, add-ons/merch, promo codes, ticket tiers as real inventory
- Organizer payout dashboard + refunds
- Discovery/recommendations, native mobile wallet passes
- Vendor marketplace (planner shortlist → real quotes)
