<?php
namespace App\Services;
use App\Models\Ticket;
class WalletCalendarService{
 public function ics(Ticket $t):string{
  $e=$t->event; $fmt=fn($d)=>$d->copy()->utc()->format('Ymd\THis\Z');
  $esc=fn($s)=>str_replace([",",";","\n"],['\,','\;','\n'],(string)$s);
  return implode("\r\n",['BEGIN:VCALENDAR','VERSION:2.0','PRODID:-//Soirra//Tickets//EN','BEGIN:VEVENT',
   'UID:'.$t->ticket_number.'@soirra','DTSTAMP:'.$fmt(now()),'DTSTART:'.$fmt($e->startsAt()),'DTEND:'.$fmt($e->endsAt()),
   'SUMMARY:'.$esc($e->title),'LOCATION:'.$esc($e->addressLine()?:$e->location),
   'DESCRIPTION:'.$esc('Soirra ticket '.$t->displayNumber().' for '.$t->attendeeName()),
   'END:VEVENT','END:VCALENDAR','']);
 }
 public function googleCalendarUrl(Ticket $t):string{
  $e=$t->event;$f=fn($d)=>$d->copy()->utc()->format('Ymd\THis\Z');
  return 'https://calendar.google.com/calendar/render?'.http_build_query(['action'=>'TEMPLATE','text'=>$e->title,'dates'=>$f($e->startsAt()).'/'.$f($e->endsAt()),'details'=>'Soirra ticket '.$t->displayNumber(),'location'=>$e->addressLine()?:$e->location]);
 }
 /** Wallet pass payload. Apple .pkpass signing needs APPLE_WALLET_* certs; Google needs issuer JWT — payload ready, honest state. */
 public function pass(Ticket $t):array{
  return ['formatVersion'=>1,'passTypeIdentifier'=>config('services.apple_wallet.pass_type_id'),'serialNumber'=>$t->ticket_number,
   'organizationName'=>'Soirra','description'=>$t->event->title,
   'eventTicket'=>['primaryFields'=>[['key'=>'event','label'=>'EVENT','value'=>$t->event->title]],
    'secondaryFields'=>[['key'=>'attendee','label'=>'ATTENDEE','value'=>$t->attendeeName()],['key'=>'ticket','label'=>'TICKET','value'=>$t->displayNumber()]]],
   'barcode'=>['format'=>'PKBarcodeFormatQR','message'=>$t->qrPayload(),'messageEncoding'=>'iso-8859-1'],
   'apple_signing_configured'=>filled(config('services.apple_wallet.certificate_path')),
   'google_wallet_configured'=>filled(config('services.google_wallet.issuer_id'))];
 }
}
