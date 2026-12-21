@extends('layouts.app')@section('title','Growth tools')@section('content')
<section class="ef-container" style="padding:3rem 1rem"><h1>Growth tools</h1>
@if(session('status'))<p>{{ session('status') }}</p>@endif
<p><strong>Available balance:</strong> {{ \App\Support\Money::format($balance) }} · <strong>Affiliate link:</strong> {{ url('/discover') }}?ref={{ $affiliate->code }} ({{ $affiliate->percent }}%)</p>
<h2>Request payout</h2><form method="post" action="{{ route('organizer.payouts') }}">@csrf
<input name="amount" type="number" step="0.01" placeholder="Amount" required><input name="bank_code" placeholder="Bank code" required>
<input name="account_number" placeholder="Account number" required><input name="account_name" placeholder="Account name" required><button>Request payout</button></form>
@foreach($payouts as $p)<p>{{ $p->reference }} · {{ \App\Support\Money::format($p->amount,$p->currency) }} · {{ $p->status }} · {{ $p->maskedAccount() }}</p>@endforeach
<h2>Webhook integration</h2><form method="post" action="{{ route('organizer.integrations') }}">@csrf
<input name="provider" placeholder="Zapier / Make / custom" required><input name="webhook_url" type="url" placeholder="https://…" required><button>Add integration</button></form>
@forelse($events as $event)<article style="border:1px solid #ddd;border-radius:16px;padding:1rem;margin:1rem 0">
<h2>{{ $event->title }}</h2>
<p>Tiers: {{ $event->ticketTiers->pluck('name')->join(', ') ?: 'none' }} · Promos: {{ $event->promoCodes->pluck('code')->join(', ') ?: 'none' }} · Questions: {{ $event->customQuestions->count() }} · Upsells: {{ $event->upsells->pluck('name')->join(', ') ?: 'none' }}</p>
<form method="post" action="{{ route('organizer.tiers',$event) }}">@csrf<input name="name" placeholder="Tier e.g. VIP" required><input name="price_amount" type="number" step="0.01" placeholder="Price" required><input name="inventory" type="number" placeholder="Inventory"><button>Add tier</button></form>
<form method="post" action="{{ route('organizer.promos',$event) }}">@csrf<input name="code" placeholder="PROMO10" required><input name="percent_off" type="number" placeholder="% off"><input name="max_uses" type="number" placeholder="Max uses"><button>Add promo</button></form>
<form method="post" action="{{ route('organizer.questions',$event) }}">@csrf<input name="label" placeholder="Custom question" required><label><input type="checkbox" name="required" value="1"> Required</label><button>Add question</button></form>
<form method="post" action="{{ route('organizer.upsells',$event) }}">@csrf<input name="name" placeholder="Upsell e.g. Merch" required><input name="price_amount" type="number" step="0.01" placeholder="Price" required><button>Add upsell</button></form>
<form method="post" action="{{ route('events.service-request',$event) }}">@csrf<select name="type"><option>mobility</option><option>security</option><option>management</option><option>venue</option><option>staffing</option></select><input name="details" placeholder="What do you need?" required><button>Request service quote</button></form>
<p><a href="{{ route('admin.tickets.checkin.offline',$event) }}">Offline check-in</a></p></article>
@empty<p>Create an event first.</p>@endforelse</section>@endsection
