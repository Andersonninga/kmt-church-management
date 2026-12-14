<?php

namespace App\Mail;

use Illuminate\Support\Facades\Http;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\MessageConverter;

class BrevoApiTransport extends AbstractTransport
{
    public function __construct(private readonly string $apiKey)
    {
        parent::__construct();
    }

    protected function doSend(SentMessage $message): void
    {
        if (trim($this->apiKey) === '') {
            throw new \RuntimeException('BREVO_API_KEY haijawekwa.');
        }

        $email = MessageConverter::toEmail($message->getOriginalMessage());
        $from = $email->getFrom()[0] ?? null;

        $fromAddress = $from?->getAddress() ?: (string) config('mail.from.address');
        $fromName = $from?->getName() ?: (string) config('mail.from.name');

        $to = array_map(fn ($addr) => [
            'email' => $addr->getAddress(),
            'name' => $addr->getName() ?: $addr->getAddress(),
        ], $email->getTo());

        $payload = array_filter([
            'sender' => [
                'email' => $fromAddress,
                'name' => $fromName ?: 'KMT',
            ],
            'to' => $to,
            'subject' => (string) $email->getSubject(),
            'htmlContent' => $email->getHtmlBody() ? (string) $email->getHtmlBody() : null,
            'textContent' => $email->getTextBody() ? (string) $email->getTextBody() : null,
        ], fn ($v) => $v !== null && $v !== '');

        $response = Http::withHeaders([
            'api-key' => $this->apiKey,
            'accept' => 'application/json',
        ])->timeout(15)->post('https://api.brevo.com/v3/smtp/email', $payload);

        if (! $response->successful()) {
            throw new \RuntimeException('Brevo API error ('.$response->status().'): '.$response->body());
        }
    }

    public function __toString(): string
    {
        return 'brevo';
    }
}
