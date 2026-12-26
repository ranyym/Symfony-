<?php

namespace App\Service;

use App\Entity\Order;
use App\Entity\Ticket;
use Dompdf\Dompdf;
use Dompdf\Options;
use Endroid\QrCode\Color\Color;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\RoundBlockSizeMode;
use Endroid\QrCode\Writer\SvgWriter;
use Twig\Environment;

class PdfTicketService
{
    public function __construct(
        private readonly Environment $twig,
    ) {
    }

    public function generateQrDataUri(Ticket $ticket): string
    {
        $typeTicket = $ticket->getTypeTicket();
        $event = $typeTicket?->getEvent();
        $order = $ticket->getOrder();

        $payload = implode('|', [
            'TUNIPASS',
            $ticket->getNumTicket(),
            $order?->getReference() ?? '',
            $ticket->getNumPlace(),
            $event?->getTitre() ?? '',
            $event?->getDate()?->format('Y-m-d H:i') ?? '',
        ]);

        $qrCode = new QrCode(
            data: $payload,
            encoding: new Encoding('UTF-8'),
            errorCorrectionLevel: ErrorCorrectionLevel::Medium,
            size: 180,
            margin: 6,
            roundBlockSizeMode: RoundBlockSizeMode::Margin,
            foregroundColor: new Color(8, 18, 38),
            backgroundColor: new Color(255, 255, 255),
        );

        $writer = new SvgWriter();
        $result = $writer->write($qrCode);

        return $result->getDataUri();
    }

    public function renderSingleTicketPdf(Ticket $ticket): string
    {
        $html = $this->twig->render('pdf/ticket.html.twig', [
            'ticket' => $ticket,
            'qrDataUri' => $this->generateQrDataUri($ticket),
        ]);

        return $this->renderHtmlToPdf($html);
    }

    public function renderOrderTicketsPdf(Order $order): string
    {
        $ticketsWithQr = [];
        foreach ($order->getTickets() as $ticket) {
            $ticketsWithQr[] = [
                'ticket' => $ticket,
                'qrDataUri' => $this->generateQrDataUri($ticket),
            ];
        }

        $html = $this->twig->render('pdf/order_tickets.html.twig', [
            'order' => $order,
            'ticketsWithQr' => $ticketsWithQr,
        ]);

        return $this->renderHtmlToPdf($html);
    }

    private function renderHtmlToPdf(string $html): string
    {
        $options = new Options();
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isRemoteEnabled', false);
        $options->set('isHtml5ParserEnabled', true);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return (string) $dompdf->output();
    }
}
