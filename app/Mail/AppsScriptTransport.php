<?php

namespace App\Mail;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\MessageConverter;

class AppsScriptTransport extends AbstractTransport
{
    public function __construct(
        private string $url,
        private string $secret,
        private int $timeout = 25,
        private string $fromName = 'TogoTroc',
    ) {
        parent::__construct();
    }

    protected function doSend(SentMessage $message): void
    {
        if ($this->url === '' || $this->secret === '') {
            throw new TransportException('AppsScript : configuration manquante.');
        }

        $email = MessageConverter::toEmail($message->getOriginalMessage());

        $html = $this->asString($email->getHtmlBody());
        $text = $this->asString($email->getTextBody());

        $attachments = [];
        $inline = [];
        $i = 0;

        foreach ($email->getAttachments() as $part) {
            $content = base64_encode($this->asString($part->getBody()));
            $mime = $part->getMediaType() . '/' . $part->getMediaSubtype();

            if ($part->getDisposition() === 'inline') {
                $i++;
                $cid = 'img' . $i;
                foreach (array_filter([$part->getContentId(), $part->getFilename()]) as $id) {
                    $html = str_replace('cid:' . $id, 'cid:' . $cid, $html);
                }
                $inline[] = ['cid' => $cid, 'name' => $part->getFilename() ?: $cid . '.png', 'mimeType' => $mime, 'contentBase64' => $content];
            } else {
                $attachments[] = ['name' => $part->getFilename() ?: 'piece_jointe', 'mimeType' => $mime, 'contentBase64' => $content];
            }
        }

        $replyTo = $email->getReplyTo()[0] ?? null;
        $replyToAddress = $replyTo?->getAddress();

        foreach ($message->getEnvelope()->getRecipients() as $recipient) {
            try {
                $payload = [
                    'secret'       => $this->secret,
                    'to'           => $recipient->getAddress(),
                    'subject'      => (string) $email->getSubject(),
                    'html'         => $html,
                    'text'         => $text,
                    'fromName'     => $this->fromName,
                    'attachments'  => $attachments,
                    'inlineImages' => $inline,
                ];

                if (trim($text) !== '') {
                    $payload['textBody'] = $text;
                }

                if (is_string($replyToAddress) && trim($replyToAddress) !== '') {
                    $payload['replyTo'] = $replyToAddress;
                }

                $response = Http::timeout($this->timeout)
                    ->connectTimeout(5)
                    ->asJson()
                    ->acceptJson()
                    ->post($this->url, $payload);
            } catch (ConnectionException) {
                throw new TransportException('AppsScript : échec de connexion au service.');
            }

            if (! $response->successful() || $response->json('ok') !== true) {
                throw new TransportException(
                    'AppsScript : envoi refusé (HTTP ' . $response->status() . ').'
                );
            }
        }
    }

    private function asString($value): string
    {
        if (is_resource($value)) {
            return (string) stream_get_contents($value);
        }
        return (string) $value;
    }

    public function __toString(): string
    {
        return 'appsscript';
    }
}
