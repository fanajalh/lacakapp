<?php

namespace App\Mail\Transport;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\MessageConverter;

class AppscriptTransport extends AbstractTransport
{
    public function __construct(
        protected string $url,
        protected string $token,
    ) {
        parent::__construct();
    }

    protected function doSend(SentMessage $message): void
    {
        $endpoint = trim($this->url);
        $token = trim($this->token);

        if ($endpoint === '' || $token === '') {
            throw new RuntimeException('Web App URL dan Secret Token Google Apps Script belum dikonfigurasi.');
        }

        // Proteksi SSRF: pastikan tujuan selalu endpoint resmi Google Apps Script via HTTPS
        $parsedHost = strtolower((string) parse_url($endpoint, PHP_URL_HOST));
        $parsedScheme = strtolower((string) parse_url($endpoint, PHP_URL_SCHEME));
        if ($parsedScheme !== 'https' || $parsedHost !== 'script.google.com') {
            throw new RuntimeException('Endpoint Google Apps Script ditolak: hanya domain https://script.google.com yang diizinkan.');
        }

        $email = MessageConverter::toEmail($message->getOriginalMessage());

        $to = collect($email->getTo())
            ->map(fn (Address $addr): string => $addr->getAddress())
            ->filter()
            ->implode(',');

        if ($to === '') {
            throw new RuntimeException('Alamat penerima email (To) kosong.');
        }

        $from = $email->getFrom()[0] ?? null;
        $replyTo = $email->getReplyTo()[0] ?? null;

        $response = Http::timeout(15)
            ->withOptions(['allow_redirects' => ['max' => 3, 'strict' => false, 'protocols' => ['https']]])
            ->acceptJson()
            ->post($endpoint, [
                'token' => $token,
                'to' => $to,
                'subject' => (string) ($email->getSubject() ?? ''),
                'text' => (string) ($email->getTextBody() ?? ''),
                'html' => (string) ($email->getHtmlBody() ?? ''),
                'from_name' => $from?->getName() ?: config('mail.from.name', 'Lacak.app'),
                'reply_to' => $replyTo?->getAddress() ?: '',
            ]);

        if (! $response->successful()) {
            throw new RuntimeException('Apps Script HTTP '.$response->status().': '.Str::limit(strip_tags($response->body()), 200));
        }

        $json = $response->json();
        if (! is_array($json) || ($json['ok'] ?? false) !== true) {
            $err = is_array($json) ? (string) ($json['error'] ?? 'Unknown error') : 'Respon bukan JSON valid (pastikan akses Web App diset Anyone).';
            throw new RuntimeException('Apps Script error: '.Str::limit($err, 200));
        }
    }

    public function __toString(): string
    {
        return 'appscript';
    }
}
