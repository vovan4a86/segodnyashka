<?php

namespace App\Services\News;

use Carbon\CarbonImmutable;
use Illuminate\Http\Client\Pool;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Загружает RSS/Atom из config('news.feeds') параллельно.
 * Падение одного источника не ломает остальные — оно попадает в failures.
 */
class RssFetcher
{
    public function fetchAll(): FeedFetchResult
    {
        $feeds = array_values(config('news.feeds', []));
        $timeout = (int) config('news.http_timeout', 8);
        $ua = (string) config('news.user_agent');

        if ($feeds === []) {
            return new FeedFetchResult([], [], 0);
        }

        $responses = Http::pool(function (Pool $pool) use ($feeds, $timeout, $ua) {
            foreach ($feeds as $i => $feed) {
                $pool->as((string) $i)
                    ->withHeaders(['User-Agent' => $ua, 'Accept' => 'application/rss+xml, application/xml, text/xml, */*'])
                    ->timeout($timeout)
                    ->connectTimeout(min(5, $timeout))
                    ->get($feed['url']);
            }
        });

        $items = [];
        $failures = [];

        foreach ($feeds as $i => $feed) {
            $name = $feed['name'];
            $resp = $responses[(string) $i] ?? null;

            // При сетевой ошибке пул возвращает исключение, а не ответ.
            if ($resp instanceof Throwable || $resp === null) {
                $failures[$name] = 'нет соединения';

                continue;
            }

            if (! $resp->successful()) {
                $failures[$name] = 'ответ сервера '.$resp->status();

                continue;
            }

            try {
                $parsed = $this->parse($resp->body(), $name);
            } catch (Throwable) {
                $failures[$name] = 'не удалось разобрать ленту';

                continue;
            }

            if ($parsed === []) {
                $failures[$name] = 'лента пуста';

                continue;
            }

            array_push($items, ...$parsed);
        }

        return new FeedFetchResult($items, $failures, count($feeds));
    }

    /** @return array<int, FeedItem> */
    public function parse(string $xml, string $source): array
    {
        $prev = libxml_use_internal_errors(true);

        try {
            // LIBXML_NONET — запрет сетевых обращений (защита от XXE).
            $doc = simplexml_load_string($xml, \SimpleXMLElement::class, LIBXML_NOCDATA | LIBXML_NONET);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($prev);
        }

        if ($doc === false) {
            throw new \RuntimeException('invalid xml');
        }

        $items = [];

        // RSS 2.0
        if (isset($doc->channel->item)) {
            foreach ($doc->channel->item as $node) {
                $items[] = $this->build(
                    (string) $node->title,
                    (string) $node->link,
                    (string) $node->description,
                    (string) $node->pubDate,
                    $source,
                );
            }
        }
        // Atom
        elseif (isset($doc->entry)) {
            foreach ($doc->entry as $node) {
                $link = '';
                foreach ($node->link as $l) {
                    $rel = (string) ($l['rel'] ?? 'alternate');
                    if ($rel === 'alternate' || $link === '') {
                        $link = (string) ($l['href'] ?? '');
                    }
                }
                $items[] = $this->build(
                    (string) $node->title,
                    $link,
                    (string) ($node->summary ?? $node->content ?? ''),
                    (string) ($node->published ?? $node->updated ?? ''),
                    $source,
                );
            }
        }

        return array_values(array_filter($items));
    }

    private function build(string $title, string $url, string $desc, string $date, string $source): ?FeedItem
    {
        $title = $this->clean($title);
        $url = trim($url);

        // Только http(s)-ссылки на оригинал. Всё остальное отбрасываем.
        if ($title === '' || ! preg_match('#^https?://#i', $url)) {
            return null;
        }

        $summary = $this->clean($desc);
        $summary = $summary === '' ? null : mb_strimwidth($summary, 0, 240, '…', 'UTF-8');

        $published = null;
        if (trim($date) !== '') {
            try {
                $published = CarbonImmutable::parse($date)->utc();
            } catch (Throwable) {
                $published = null;
            }
        }

        return new FeedItem($title, $url, $source, $summary, $published);
    }

    private function clean(string $text): string
    {
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(preg_replace('/\s+/u', ' ', $text) ?? '');
    }
}
