@extends('layouts.app')@section('title','Pick your seats')@section('content')
<section class="ef-container" style="padding:3rem 1rem"><h1>Pick your table &amp; seats — {{ $event->title }}</h1>
<p><span style="color:#16a34a">● Available</span> <span style="color:#f59e0b">● Reserved</span> <span style="color:#9ca3af">● Sold</span> · Pick one seat per person; a whole table can be booked for your group, each guest gets their own QR ticket.</p>
<p id="picked">No seats picked yet.</p>
<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:1rem">
@foreach($map as $table)<article style="border:2px solid #e5e7eb;border-radius:50%/12%;padding:1.2rem;text-align:center">
<h2>{{ $table['name'] }}</h2>
<div style="display:flex;flex-wrap:wrap;gap:.4rem;justify-content:center">
@foreach($table['seats'] as $seat)
<button type="button" class="seat" data-id="{{ $seat['id'] }}" data-label="{{ $seat['label'] }}" @disabled($seat['status']!=='available')
 style="border-radius:999px;padding:.55rem .7rem;border:0;color:#fff;background:{{ $seat['status']==='available'?'#16a34a':($seat['status']==='reserved'?'#f59e0b':'#9ca3af') }}">{{ $seat['label'] }}</button>
@endforeach</div></article>@endforeach</div>
<button id="hold" style="margin-top:1rem;padding:1rem 2rem">Hold my seats for 10 minutes</button>
<a id="go" href="{{ route('registrations.create',$event) }}" style="display:none;margin-left:1rem">Continue to checkout →</a>
<script>
const picked=new Map();
document.querySelectorAll('.seat').forEach(b=>b.onclick=()=>{const id=+b.dataset.id;
 if(picked.has(id)){picked.delete(id);b.style.outline='';}else{picked.set(id,b.dataset.label);b.style.outline='3px solid #111';}
 document.getElementById('picked').textContent=picked.size?('Picked: '+[...picked.values()].join(', ')):'No seats picked yet.';});
document.getElementById('hold').onclick=async()=>{if(!picked.size)return alert('Pick at least one seat.');
 const r=await fetch('{{ route('events.seats.hold',$event) }}',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-TOKEN':'{{ csrf_token() }}'},body:JSON.stringify({seat_ids:[...picked.keys()]})});
 const d=await r.json(); if(!r.ok)return alert(d.error||'Seats unavailable.');
 sessionStorage.setItem('soirra-seats-{{ $event->id }}',JSON.stringify({seat_ids:[...picked.keys()],hold_token:d.hold_token}));
 const go=document.getElementById('go');go.href='{{ route('registrations.create',$event) }}?'+[...picked.keys()].map(id=>'seat_ids[]='+id).join('&');go.style.display='inline';go.textContent='Seats held ✓ Continue to checkout →';};
</script></section>@endsection
