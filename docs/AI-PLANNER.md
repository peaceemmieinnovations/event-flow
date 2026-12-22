# Soirra AI Planner — free providers, honest fallback

The planner **always works**: with no key at all it builds the complete
smart-template plan (concept, venue brief, budget, vendors, timeline,
ticket tiers, flyer, social/email kits, run sheet, check-in, analytics).
A free AI key only upgrades the summary + marketing copy. The plan page
says plainly which happened ("Enhanced by Gemini AI" or "Smart plan").

## Provider order (first good answer wins)

1. **Gemini** (Google AI Studio, free) — `GEMINI_API_KEY`
2. **Groq** (free) — `GROQ_API_KEY`
3. **OpenRouter** `:free` router — `OPENROUTER_API_KEY`
4. **Lovable** (optional, your own endpoint) — see below
5. Smart template

Each provider tries two current models, because free models retire often
(that is what broke the old planner: `gemini-2.5-flash` /
`llama-3.3-70b-versatile` went stale). Defaults, verified on SSGIN
22 Dec 2026: Gemini `gemini-3.5-flash-lite`, Groq `openai/gpt-oss-120b`,
OpenRouter `openrouter/free`. Override any with `GEMINI_MODEL`,
`GROQ_MODEL`, `OPENROUTER_MODEL` in the server `.env` — no code change.

Free tiers have daily/minute caps and are not unlimited; the chain +
template means a cap hit never breaks planning, it just falls through.

## Switch AI on (server only, keys never in chat or browser)

1. Create one free key: Google AI Studio (Gemini) or Groq console.
   Peace already has Gemini + Groq keys working in SSGIN — create
   **separate** keys for Soirra so one app's cap/ban can't hurt the other.
2. In the Soirra server `.env` add e.g. `GEMINI_API_KEY=...` and
   `GROQ_API_KEY=...` (both = stronger fallback).
3. Run `php artisan config:clear` then `php artisan soirra:ai-check`.
4. Open the planner, build a plan, check the page says "Enhanced by … AI".

## About Lovable AI — the honest answer

There is no legitimate "create a Lovable account and take its AI key for
Soirra" route. `LOVABLE_API_KEY` is generated per Lovable project and is
meant to be used **inside that project's backend** (Lovable Cloud /
Supabase edge functions); the workspace `lov_…` API key manages projects
and needs Business/Enterprise — it does not call AI models. Extracting a
project key into this Laravel app would break Lovable's terms and can get
the account/credits cut off, so Soirra does not do that.

The supported way, if ever wanted: build a tiny Lovable Cloud edge
function in your own Lovable project that calls Lovable's AI gateway, and
point Soirra at **that function's URL** with a shared secret you invent:

```
LOVABLE_AI_ENDPOINT=https://<your-project>.supabase.co/functions/v1/soirra-ai
LOVABLE_AI_SECRET=<a long random secret you set on both sides>
LOVABLE_AI_MODEL=google/gemini-3.5-flash-lite
```

The function must check the `Authorization: Bearer <secret>` header and
return OpenAI-style `choices[0].message.content`. It sits last in the
chain, after the three free providers, so it is a bonus — not a dependency.
In practice Gemini + Groq free keys give the same models with less risk.
