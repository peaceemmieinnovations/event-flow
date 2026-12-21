@extends('layouts.admin')@section('title','Offline check-in')@section('content')
<section style="padding:1rem;max-width:720px"><h1>Offline check-in — {{ $event->title }}</h1>
<p>Register this device once, download the ticket list, then scan/type codes with no network. Scans queue on this device and sync when back online. First valid scan wins across devices.</p>
<button id="reg">Register this device</button> <button id="dl">Download ticket list</button> <button id="sync">Sync queued scans</button>
<p id="msg"></p><input id="code" placeholder="Scan or type ticket code" style="width:100%;padding:1rem;font-size:1.2rem">
<button id="add" style="width:100%;padding:1rem">Check in</button><ul id="log"></ul></section>
<script>
const K='soirra-device-{{ $event->id }}',Q='soirra-queue-{{ $event->id }}',M='soirra-manifest-{{ $event->id }}';
const msg=t=>document.getElementById('msg').textContent=t;
const queue=()=>JSON.parse(localStorage.getItem(Q)||'[]');
async function sha(s){const b=await crypto.subtle.digest('SHA-256',new TextEncoder().encode(s));return [...new Uint8Array(b)].map(x=>x.toString(16).padStart(2,'0')).join('')}
document.getElementById('reg').onclick=async()=>{const r=await fetch('{{ route('admin.tickets.checkin.devices',$event) }}',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-TOKEN':'{{ csrf_token() }}'},body:JSON.stringify({name:navigator.userAgent.slice(0,60)})});const d=await r.json();localStorage.setItem(K,d.device_key);msg('Device registered.');};
document.getElementById('dl').onclick=async()=>{const r=await fetch('{{ route('admin.tickets.checkin.manifest',$event) }}',{headers:{'X-Device-Key':localStorage.getItem(K)||''}});const d=await r.json();localStorage.setItem(M,JSON.stringify(d));msg(d.tickets.length+' tickets downloaded for offline use.');};
document.getElementById('add').onclick=async()=>{const code=document.getElementById('code').value.trim();if(!code)return;
 const man=JSON.parse(localStorage.getItem(M)||'{"tickets":[]}');const h=await sha(code),hn=await sha(code.toUpperCase());
 const t=man.tickets.find(x=>x.hash===h||x.number_hash===hn);
 const q=queue();q.push({client_uuid:crypto.randomUUID(),lookup:code,checked_in_at:new Date().toISOString()});localStorage.setItem(Q,JSON.stringify(q));
 document.getElementById('log').insertAdjacentHTML('afterbegin','<li>'+(t?('✓ '+t.attendee+' · '+t.ticket_number):'⚠ Not in downloaded list — queued for server check')+'</li>');
 document.getElementById('code').value='';msg(q.length+' scan(s) queued.');};
document.getElementById('sync').onclick=async()=>{const q=queue();if(!q.length)return msg('Nothing queued.');
 const r=await fetch('{{ route('admin.tickets.checkin.sync',$event) }}',{method:'POST',headers:{'Content-Type':'application/json','X-Device-Key':localStorage.getItem(K)||''},body:JSON.stringify({scans:q})});
 const d=await r.json();localStorage.setItem(Q,'[]');msg('Synced: '+d.results.map(x=>x.result).join(', '));};
msg(queue().length+' scan(s) queued on this device.');
</script>@endsection
