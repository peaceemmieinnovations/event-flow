@extends('layouts.app')@section('title','Discover')@section('content')
<section class="ef-container" style="padding:3rem 1rem"><h1>Discover events</h1>
<form method="get" style="display:flex;gap:.5rem;flex-wrap:wrap;margin:1rem 0">
<input name="q" value="{{ $filters['q']??'' }}" placeholder="Search events, city…">
<select name="city"><option value="">Any city</option>@foreach($cities as $c)<option @selected(($filters['city']??'')===$c)>{{ $c }}</option>@endforeach</select>
<select name="category"><option value="">Any category</option>@foreach(\App\Models\Event::CATEGORIES as $c)<option value="{{ $c }}" @selected(($filters['category']??'')===$c)>{{ ucwords(str_replace('-',' ',$c)) }}</option>@endforeach</select>
<select name="price"><option value="">Free + paid</option><option value="free">Free</option><option value="paid">Paid</option></select>
<select name="format"><option value="">Any format</option><option value="in_person">In person</option><option value="online">Online</option><option value="hybrid">Hybrid</option></select>
<input type="date" name="date" value="{{ $filters['date']??'' }}">
<select name="sort"><option value="trending">Trending</option><option value="soonest">Soonest</option><option value="newest">Newest</option></select>
<button>Search</button></form>
<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:1rem">
@forelse($events as $event)<article style="border:1px solid #ddd;border-radius:16px;padding:1rem">
@if($event->is_featured)<strong>Featured</strong>@endif
<h2><a href="{{ route('events.show',$event) }}">{{ $event->title }}</a></h2>
<p>{{ $event->event_date->format('D, M j Y') }} · {{ $event->city }} · {{ $event->priceLabel() }}</p>
<p>{{ $event->sold ?? 0 }} going</p>
@auth<form method="post" action="{{ route('events.save',$event) }}">@csrf<button>Save</button></form>@endauth
</article>@empty<p>No events found. Try another city or date.</p>@endforelse</div>
{{ $events->links() }}</section>@endsection
