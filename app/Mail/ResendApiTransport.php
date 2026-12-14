<?php

namespace App\Mail;

use Illuminate\Support\Facades\Http;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\MessageConverter;

class ResendApiTransport extends AbstractTransport
{
    public function __construct(private readonly string $apiKey)
    {
        parent::__construct();
    }

    protected function doSend(SentMessage $message): void
    {
        if (trim($this->apiKey) === '') {
            throw new \RuntimeException('RESEND_API_KEY haijawekwa.');
        }

        $email = MessageConverter::toEmail($message->getOriginalMessage());
        $from = $email->getFrom()[0] ?? null;

        $fromAddress = $from?->getAddress() ?: (string) config('mail.from.address');
        $fromName = $from?->getName() ?: (string) config('mail.from.name');
        $formattedFrom = $fromName ? "{$fromName} <{$fromAddress}>" : $fromAddress;

        $to = array_map(fn ($addr) => $addr->getAddress(), $email->getTo());

        $payload = array_filter([
            'from' => $formattedFrom,
            'to' => $to,
            'subject' => (string) $email->getSubject(),
            'html' => $email->getHtmlBody() ? (string) $email->getHtmlBody() : null,
            'text' => $email->getTextBody() ? (string) $email->getTextBody() : null,
        ], fn ($v) => $v !== null && $v !== '');

        $response = Http::withToken($this->apiKey)
            ->acceptJson()
            ->timeout(15)
            ->post('https://api.resend.com/emails', $payload);

        if (! $response->successful()) {
            throw new \RuntimeException('Resend API error ('.$response->status().'): '.$response->body());
        }
    }

    public function __toString(): string
    {
        return 'resend';
    }
}
