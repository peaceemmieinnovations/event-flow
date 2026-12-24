<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Services\TicketDownloadService;
use Illuminate\Http\Response;
use Illuminate\View\View;

class TicketController extends Controller
{
    /**
     * The 64-character token in the URL is the ticket's only credential, so the
     * ticket is never looked up by its sequential ID.
     */
    public function show(string $token): View
    {
        return view('tickets.show', [
            'ticket' => $this->findTicket($token),
        ]);
    }

    public function print(string $token): View
    {
        return view('tickets.print', [
            'ticket' => $this->findTicket($token),
        ]);
    }

    public function downloadPdf(string $token, TicketDownloadService $downloads): Response
    {
        $ticket = $this->findTicket($token);

        return $this->download(
            $downloads->pdf($ticket),
            $downloads->filename($ticket, 'pdf'),
            'application/pdf',
        );
    }

    public function downloadSvg(string $token, TicketDownloadService $downloads): Response
    {
        $ticket = $this->findTicket($token);

        return $this->download(
            $downloads->svg($ticket),
            $downloads->filename($ticket, 'svg'),
            'image/svg+xml',
        );
    }

    private function download(string $contents, string $filename, string $mime): Response
    {
        return response($contents, 200, [
            'Content-Type' => $mime,
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Content-Length' => (string) strlen($contents),
            // The file carries the door QR code: never cache or index it.
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
            'X-Robots-Tag' => 'noindex, nofollow',
        ]);
    }

    private function findTicket(string $token): Ticket
    {
        abort_unless(strlen($token) === 64, 404);

        return Ticket::query()
            ->with(['event', 'registration', 'checkedInBy'])
            ->where('token', $token)
            ->firstOrFail();
    }
}
