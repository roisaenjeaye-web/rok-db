<?php

namespace App\Services\General;

use GuzzleHttp\Psr7\Utils;
use Illuminate\Support\Facades\Http;
use Psr\Http\Message\RequestInterface;

/**
 * Menyisipkan konteks server lokal ke request chat-completion yang sudah ada
 * (StudentLifeService AI Coach) TANPA mengubah kode pemanggil dan TANPA
 * panggilan AI tambahan => 0 token ekstra.
 *
 * Hanya request POST ke host yang terdaftar di general.coach.hosts yang disentuh.
 * Semua kegagalan di-swallow: request asli harus selalu tetap jalan.
 *
 * Catatan: Http::globalRequestMiddleware memakai Guzzle Middleware::mapRequest,
 * sehingga callable menerima PSR-7 RequestInterface (bukan Illuminate Request).
 */
class CoachContextInjector
{
    public const MARKER = '[KONTEKS SISTEM LOKAL';

    public function register(): void
    {
        if (! config('general.coach.enabled', true) || ! config('general.coach.inject', true)) {
            return;
        }

        Http::globalRequestMiddleware(fn (RequestInterface $request) => $this->inject($request));
    }

    /** Middleware: kembalikan request (mungkin sudah dimodifikasi) apa adanya. */
    public function inject(RequestInterface $request): RequestInterface
    {
        try {
            if (strtoupper($request->getMethod()) !== 'POST') {
                return $request;
            }

            $host = strtolower($request->getUri()->getHost());

            if (! $this->hostAllowed($host)) {
                return $request;
            }

            $body = (string) $request->getBody();

            if ($body === '' || strlen($body) > 2_000_000) {
                return $request;
            }

            $json = json_decode($body, true);

            if (! is_array($json)) {
                return $request;
            }

            $patched = $this->injectIntoPayload($json);

            if ($patched === null) {
                return $request;
            }

            $encoded = json_encode($patched, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

            if (! is_string($encoded) || $encoded === '') {
                return $request;
            }

            return $request
                ->withBody(Utils::streamFor($encoded))
                ->withHeader('Content-Length', (string) strlen($encoded));
        } catch (\Throwable) {
            return $request;
        }
    }

    public function hostAllowed(string $host): bool
    {
        if ($host === '') {
            return false;
        }

        foreach ((array) config('general.coach.hosts', []) as $allowed) {
            $allowed = strtolower(trim((string) $allowed));

            if ($allowed === '') {
                continue;
            }

            if ($host === $allowed || str_ends_with($host, '.'.$allowed)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Sisipkan blok konteks ke payload. Null = tidak ada yang diubah.
     *
     * @param  array<string,mixed>  $json
     * @return array<string,mixed>|null
     */
    public function injectIntoPayload(array $json): ?array
    {
        $block = app(LocalContextProvider::class)->promptBlock((int) config('general.coach.max_chars', 900));

        if ($block === '') {
            return null;
        }

        /* Sudah pernah disisipkan (retry request) -> jangan dobel. */
        foreach (['messages', 'system', 'prompt'] as $key) {
            if (isset($json[$key]) && is_string($json[$key]) && str_contains($json[$key], self::MARKER)) {
                return null;
            }
        }

        if (isset($json['messages']) && is_array($json['messages'])) {
            foreach ($json['messages'] as $i => $message) {
                if (($message['role'] ?? null) === 'system' && is_string($message['content'] ?? null)) {
                    if (str_contains($message['content'], self::MARKER)) {
                        return null;
                    }

                    $json['messages'][$i]['content'] = rtrim($message['content'])."\n\n".$block;

                    return $json;
                }
            }

            array_unshift($json['messages'], ['role' => 'system', 'content' => $block]);

            return $json;
        }

        if (isset($json['system']) && is_string($json['system'])) {
            $json['system'] = rtrim($json['system'])."\n\n".$block;

            return $json;
        }

        if (isset($json['prompt']) && is_string($json['prompt'])) {
            $json['prompt'] = $block."\n\n".$json['prompt'];

            return $json;
        }

        /* Gemini generateContent: contents[0].parts[0].text */
        if (isset($json['contents'][0]['parts'][0]['text']) && is_string($json['contents'][0]['parts'][0]['text'])) {
            $json['contents'][0]['parts'][0]['text'] = $block."\n\n".$json['contents'][0]['parts'][0]['text'];

            return $json;
        }

        return null;
    }
}
