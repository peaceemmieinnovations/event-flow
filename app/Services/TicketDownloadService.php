<?php

namespace App\Services;

use App\Models\Ticket;
use Illuminate\Support\Str;

/**
 * Downloadable Soirra ticket files: a print-ready PDF and an SVG image.
 *
 * Generated with plain PHP (no dompdf/QR package) so it works on the
 * shared-hosting deploy where vendor packages cannot be installed at
 * release time. The QR encodes the same opaque token as the web ticket.
 */
final class TicketDownloadService
{
    public function filename(Ticket $ticket, string $extension): string
    {
        return 'soirra-ticket-'.Str::slug($ticket->displayNumber()).'.'.$extension;
    }

    public function statusLabel(Ticket $ticket): string
    {
        if ($ticket->isCancelled() || $ticket->registration?->isCancelled()) {
            return 'Cancelled';
        }

        return $ticket->isCheckedIn() ? 'Checked in' : 'Valid';
    }

    /**
     * Facts shown on every downloaded ticket, in display order.
     *
     * @return list<array{0: string, 1: string}>
     */
    public function facts(Ticket $ticket): array
    {
        $event = $ticket->event;
        $time = $event?->startTimeLabel()
            ? $event->startTimeLabel().($event->endTimeLabel() ? ' - '.$event->endTimeLabel() : '')
            : 'Time to be confirmed';

        $facts = [
            ['Attendee', $ticket->attendeeName()],
            ['Date', $event?->event_date?->format('l, j F Y') ?? 'Date to be confirmed'],
            ['Time', $time],
            ['Venue', $event?->addressLine() ?? $event?->location ?? 'Venue to be confirmed'],
            ['Ticket number', $ticket->displayNumber()],
            ['Reference', (string) ($ticket->registration?->reference ?? '-')],
        ];

        if ($ticket->seat_label) {
            $facts[] = ['Seat', (string) $ticket->seat_label];
        }

        return $facts;
    }

    public function svg(Ticket $ticket): string
    {
        $event = $ticket->event;
        $title = $this->xml($event?->title ?? 'Soirra event');
        $status = $this->xml($this->statusLabel($ticket));
        $number = $this->xml($ticket->displayNumber());

        $facts = '';
        $y = 244;
        foreach ($this->facts($ticket) as [$label, $value]) {
            $facts .= '<text x="64" y="'.$y.'" font-family="Arial,Helvetica,sans-serif" font-size="15" letter-spacing="2" fill="#8b7bb8">'
                .strtoupper($this->xml($label)).'</text>';
            $facts .= '<text x="64" y="'.($y + 30).'" font-family="Arial,Helvetica,sans-serif" font-size="24" font-weight="bold" fill="#1d1033">'
                .$this->xml(Str::limit($value, 44)).'</text>';
            $y += 64;
        }

        // QR stub on the right with quiet zone.
        $matrix = TicketQrCode::matrix($ticket->qrPayload());
        $module = 9;
        $qrSize = count($matrix) * $module;
        $qrX = 1200 - 64 - $qrSize - 36;
        $qrY = 210;
        $qr = '<rect x="'.($qrX - 18).'" y="'.($qrY - 18).'" width="'.($qrSize + 36).'" height="'.($qrSize + 36)
            .'" rx="18" fill="#ffffff"/>';
        foreach ($matrix as $row => $cells) {
            foreach ($cells as $col => $dark) {
                if ($dark) {
                    $qr .= '<rect x="'.($qrX + $col * $module).'" y="'.($qrY + $row * $module)
                        .'" width="'.$module.'" height="'.$module.'" fill="#150826"/>';
                }
            }
        }

        return <<<SVG
<?xml version="1.0" encoding="UTF-8"?>
<svg xmlns="http://www.w3.org/2000/svg" width="1200" height="760" viewBox="0 0 1200 760">
<defs><linearGradient id="head" x1="0" y1="0" x2="1" y2="1">
<stop offset="0" stop-color="#150826"/><stop offset="0.55" stop-color="#3b1470"/><stop offset="1" stop-color="#7c3aed"/>
</linearGradient></defs>
<rect width="1200" height="760" rx="36" fill="#fbfaff"/>
<rect width="1200" height="190" rx="36" fill="url(#head)"/>
<rect y="154" width="1200" height="36" fill="url(#head)"/>
<text x="64" y="66" font-family="Arial,Helvetica,sans-serif" font-size="20" letter-spacing="4" fill="#f5c86b">SOIRRA · ADMIT ONE</text>
<text x="64" y="132" font-family="Arial,Helvetica,sans-serif" font-size="46" font-weight="bold" fill="#ffffff">{$title}</text>
<rect x="972" y="44" width="164" height="44" rx="22" fill="none" stroke="#7ee2a8" stroke-width="2"/>
<text x="1054" y="73" text-anchor="middle" font-family="Arial,Helvetica,sans-serif" font-size="20" font-weight="bold" fill="#7ee2a8">{$status}</text>
{$facts}
<line x1="760" y1="220" x2="760" y2="690" stroke="#c9b8f2" stroke-width="3" stroke-dasharray="4 12"/>
{$qr}
<text x="982" y="612" text-anchor="middle" font-family="Arial,Helvetica,sans-serif" font-size="16" letter-spacing="3" fill="#8b7bb8">PRESENT THIS CODE AT THE DOOR</text>
<text x="982" y="652" text-anchor="middle" font-family="Arial,Helvetica,sans-serif" font-size="30" font-weight="bold" fill="#1d1033">{$number}</text>
<text x="64" y="716" font-family="Arial,Helvetica,sans-serif" font-size="17" fill="#6d5f94">Keep this ticket safe. Anyone with the QR code can present it at the door.</text>
</svg>
SVG;
    }

    public function pdf(Ticket $ticket): string
    {
        $event = $ticket->event;
        $width = 842; // A4 landscape points
        $height = 520;
        $ops = [];

        $rect = static function (float $x, float $y, float $w, float $h, string $rgb) use (&$ops, $height): void {
            $ops[] = $rgb.' rg '.self::num($x).' '.self::num($height - $y - $h).' '
                .self::num($w).' '.self::num($h).' re f';
        };
        $text = function (float $x, float $y, float $size, string $value, string $rgb, bool $bold = false) use (&$ops, $height): void {
            $ops[] = 'BT /'.($bold ? 'F2' : 'F1').' '.self::num($size).' Tf '.$rgb.' rg '
                .self::num($x).' '.self::num($height - $y).' Td ('.$this->pdfText($value).') Tj ET';
        };

        // Card + header bands (gradient approximated in steps).
        $rect(0, 0, $width, $height, '0.984 0.980 1');
        $bands = ['0.082 0.031 0.149', '0.145 0.055 0.290', '0.231 0.078 0.439', '0.486 0.227 0.929'];
        foreach ($bands as $i => $rgb) {
            $rect($i * $width / 4, 0, $width / 4 + 1, 128, $rgb);
        }

        $text(44, 46, 12, 'SOIRRA - ADMIT ONE', '0.961 0.784 0.420', true);
        foreach ($this->wrap($event?->title ?? 'Soirra event', 34) as $i => $line) {
            $text(44, 86 + $i * 30, 27, $line, '1 1 1', true);
        }
        $text($width - 150, 46, 13, strtoupper($this->statusLabel($ticket)), '0.494 0.886 0.659', true);

        $y = 176;
        foreach ($this->facts($ticket) as [$label, $value]) {
            $text(44, $y, 9.5, strtoupper($label), '0.545 0.482 0.722', true);
            $text(44, $y + 20, 15, Str::limit($value, 46), '0.114 0.063 0.200', true);
            $y += 46;
        }

        // Perforation.
        for ($dy = 150; $dy < $height - 34; $dy += 14) {
            $rect(532, $dy, 2, 7, '0.788 0.722 0.949');
        }

        // QR stub.
        $matrix = TicketQrCode::matrix($ticket->qrPayload());
        $module = 6.4;
        $qrSize = count($matrix) * $module;
        $qrX = $width - 44 - $qrSize - 14;
        $qrY = 158;
        $rect($qrX - 14, $qrY - 14, $qrSize + 28, $qrSize + 28, '1 1 1');
        foreach ($matrix as $row => $cells) {
            $runStart = null;
            foreach ($cells as $col => $dark) {
                if ($dark && $runStart === null) {
                    $runStart = $col;
                }
                if ((! $dark || $col === count($cells) - 1) && $runStart !== null) {
                    $runEnd = $dark && $col === count($cells) - 1 ? $col + 1 : $col;
                    $rect(
                        $qrX + $runStart * $module,
                        $qrY + $row * $module,
                        ($runEnd - $runStart) * $module,
                        $module,
                        '0.082 0.031 0.149',
                    );
                    $runStart = null;
                }
            }
        }
        $text($qrX + 18, $qrY + $qrSize + 48, 9.5, 'PRESENT THIS CODE AT THE DOOR', '0.545 0.482 0.722', true);
        $text($qrX + 52, $qrY + $qrSize + 76, 18, $ticket->displayNumber(), '0.114 0.063 0.200', true);
        $text(44, $height - 24, 10, 'Keep this ticket safe. Anyone with the QR code can present it at the door.', '0.427 0.373 0.580');

        $stream = implode("\n", $ops);

        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 '.$width.' '.$height.'] '
                .'/Resources << /Font << /F1 5 0 R /F2 6 0 R >> >> /Contents 4 0 R >>',
            '<< /Length '.strlen($stream).' >>'."\nstream\n".$stream."\nendstream",
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>',
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objects as $i => $object) {
            $offsets[] = strlen($pdf);
            $pdf .= ($i + 1)." 0 obj\n".$object."\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= 'xref'."\n".'0 '.(count($objects) + 1)."\n";
        $pdf .= "0000000000 65535 f \n";
        foreach ($offsets as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }
        $pdf .= 'trailer'."\n".'<< /Size '.(count($objects) + 1).' /Root 1 0 R >>'."\n"
            .'startxref'."\n".$xref."\n%%EOF\n";

        return $pdf;
    }

    private static function num(float $value): string
    {
        return rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');
    }

    private function pdfText(string $value): string
    {
        $ascii = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $value);
        $value = $ascii === false ? preg_replace('/[^\x20-\x7E]/', '', $value) : $ascii;

        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], (string) $value);
    }

    private function xml(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_XML1, 'UTF-8');
    }

    /** @return list<string> */
    private function wrap(string $value, int $width): array
    {
        $lines = explode("\n", wordwrap($value, $width, "\n", true));

        return array_slice($lines, 0, 2);
    }
}
