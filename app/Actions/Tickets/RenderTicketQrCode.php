<?php

namespace App\Actions\Tickets;

use App\Models\Ticket;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

class RenderTicketQrCode
{
    private const SIZE = 320;

    private const MARGIN = 2;

    public function __construct(private readonly TicketToken $ticketToken) {}

    /**
     * Render the ticket QR code as an inline SVG data URI.
     *
     * The raw token stays inside the QR image; it is never exposed as a separate page prop.
     */
    public function handle(Ticket $ticket): string
    {
        $writer = new Writer(
            new ImageRenderer(
                new RendererStyle(self::SIZE, self::MARGIN),
                new SvgImageBackEnd,
            ),
        );

        $svg = $writer->writeString($this->ticketToken->render($ticket));

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }
}
