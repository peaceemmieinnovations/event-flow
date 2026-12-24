<?php

namespace Tests\Feature;

use App\Models\CommunicationLog;
use App\Models\Event;
use App\Models\Registration;
use App\Models\Ticket;
use App\Notifications\EventLifecycleNotification;
use App\Services\TicketDownloadService;
use App\Services\TicketQrCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TicketDownloadTest extends TestCase
{
    use RefreshDatabase;

    private function makeTicket(): Ticket
    {
        $event = Event::factory()->published()->create(['title' => 'Download Test Event']);
        $registration = Registration::factory()->forEvent($event)->confirmed()->create();

        return Ticket::factory()->forRegistration($registration)->create();
    }

    public function test_ticket_pdf_downloads_as_an_attachment(): void
    {
        $ticket = $this->makeTicket();

        $response = $this->get(route('tickets.download.pdf', $ticket->token));

        $response->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertDownload();
        $this->assertStringStartsWith('%PDF-1.4', $response->getContent());
        $this->assertStringContainsString($ticket->displayNumber(), $response->getContent());
        $this->assertStringContainsString('%%EOF', $response->getContent());
    }

    public function test_ticket_image_downloads_as_svg_with_qr(): void
    {
        $ticket = $this->makeTicket();

        $response = $this->get(route('tickets.download.svg', $ticket->token));

        $response->assertOk()->assertDownload();
        $this->assertStringStartsWith('image/svg+xml', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('<svg', $response->getContent());
        $this->assertStringContainsString($ticket->displayNumber(), $response->getContent());
        $this->assertStringContainsString('Download Test Event', $response->getContent());
    }

    public function test_download_rejects_a_bad_token(): void
    {
        $this->get(route('tickets.download.pdf', str_repeat('a', 64)))->assertNotFound();
        $this->get(route('tickets.download.svg', 'short'))->assertNotFound();
    }

    public function test_ticket_page_offers_download_buttons(): void
    {
        $ticket = $this->makeTicket();

        $this->get(route('tickets.show', $ticket->token))
            ->assertOk()
            ->assertSee('Download ticket (PDF)')
            ->assertSee('Download image')
            ->assertSee(route('tickets.download.pdf', $ticket->token), false)
            ->assertSee(route('tickets.download.svg', $ticket->token), false);
    }

    public function test_qr_matrix_is_version_5_with_finder_patterns(): void
    {
        $matrix = TicketQrCode::matrix(str_repeat('a1b2c3d4', 8));

        $this->assertCount(37, $matrix);
        $this->assertCount(37, $matrix[0]);
        // Finder pattern corners are dark, separators light.
        $this->assertTrue($matrix[0][0]);
        $this->assertTrue($matrix[0][36]);
        $this->assertTrue($matrix[36][0]);
        $this->assertFalse($matrix[7][7]);
    }

    public function test_ticket_email_has_view_download_links_and_pdf_attachment(): void
    {
        $ticket = $this->makeTicket();
        $notification = new EventLifecycleNotification(
            $ticket->registration,
            CommunicationLog::TYPE_TICKET_ISSUED,
            ticket: $ticket,
        );

        $mail = $notification->toMail($ticket->registration);

        $this->assertSame('View your ticket', $mail->actionText);
        $this->assertSame(route('tickets.show', $ticket->token), $mail->actionUrl);
        $lines = implode("\n", $mail->introLines);
        $this->assertStringContainsString(route('tickets.download.pdf', $ticket->token), $lines);
        $this->assertStringContainsString(route('tickets.download.svg', $ticket->token), $lines);
        $this->assertCount(1, $mail->rawAttachments);
        $this->assertStringStartsWith('%PDF-1.4', $mail->rawAttachments[0]['data']);
        $this->assertSame(
            app(TicketDownloadService::class)->filename($ticket, 'pdf'),
            $mail->rawAttachments[0]['name'],
        );
    }
}
