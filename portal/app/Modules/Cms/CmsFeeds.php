<?php

namespace App\Modules\Cms;

use Carbon\CarbonImmutable;
use DOMDocument;
use DOMElement;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use stdClass;
use Throwable;

final class CmsFeeds
{
    public function __construct(private CmsFeedFetcher $fetcher) {}

    /** @return list<array{title:string,source_url:string,source_date:?string,excerpt:string,external_digest:string}> */
    public static function parse(string $xml, bool $excerptAllowed): array
    {
        if (strlen($xml) > CmsHttpsFeed::MAX_BYTES || ! mb_check_encoding($xml, 'UTF-8')
            || str_contains($xml, "\0") || preg_match('/<!\s*(DOCTYPE|ENTITY)\b/i', $xml)) {
            throw new RuntimeException('source_xml_denied');
        }
        $document = new DOMDocument;
        if (! $document->loadXML($xml, LIBXML_NONET | LIBXML_COMPACT | LIBXML_NOERROR | LIBXML_NOWARNING)
            || ! $document->documentElement || $document->doctype !== null
            || ! in_array($document->documentElement->localName, ['rss', 'feed', 'RDF'], true)) {
            throw new RuntimeException('source_xml_invalid');
        }
        $atom = $document->documentElement->localName === 'feed';
        $items = $document->getElementsByTagNameNS('*', $atom ? 'entry' : 'item');
        $rows = [];
        foreach ($items as $item) {
            if (count($rows) >= 70) {
                break;
            }
            $title = self::plain(self::field($item, 'title'), 160);
            $link = self::field($item, 'link');
            if ($atom) {
                $link = '';
                foreach ($item->getElementsByTagNameNS('*', 'link') as $element) {
                    if (in_array($element->getAttribute('rel'), ['', 'alternate'], true)) {
                        $link = $element->getAttribute('href');
                        break;
                    }
                }
            }
            $url = Cms::url($link);
            if ($title === '' || ! $url) {
                continue;
            }
            $external = self::field($item, $atom ? 'id' : 'guid');
            $when = self::field($item, $atom ? 'published' : 'pubDate') ?: self::field($item, 'updated');
            $date = null;
            if (preg_match('/\A(?:[0-9]{4}-[0-9]{2}-[0-9]{2}|[A-Za-z]{3},\s[0-9])/', $when)) {
                try {
                    $date = CarbonImmutable::parse($when)->utc()->toDateTimeString();
                } catch (Throwable) {
                    // The source timestamp is optional.
                }
            }
            $rows[] = ['title' => $title, 'source_url' => $url, 'source_date' => $date,
                'excerpt' => $excerptAllowed ? self::plain(self::field($item, $atom ? 'summary' : 'description'), 280) : '',
                'external_digest' => hash('sha256', $external !== '' ? $external : $url)];
        }

        return $rows;
    }

    private static function plain(string $text, int $limit): string
    {
        return mb_substr(trim(preg_replace('/\s+/u', ' ', strip_tags(html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8'))) ?? ''), 0, $limit);
    }

    private static function field(DOMElement $item, string $name): string
    {
        return trim($item->getElementsByTagNameNS('*', $name)->item(0)->textContent ?? '');
    }

    public function pull(stdClass $source, int $milliseconds): int
    {
        $source = DB::transaction(function () use ($source): ?stdClass {
            $query = DB::table('cms_sources')->where(['id' => $source->id, 'active' => true, 'kind' => 'feed']);
            $current = (clone $query)->lockForUpdate()->first();
            if (! $current || ($current->next_at && $current->next_at > now()->toDateTimeString())) {
                return null;
            }
            $query->update(['next_at' => now()->addMinutes($current->frequency)]);

            return $current;
        }, 3);
        if (! $source) {
            return 0;
        }
        try {
            $topics = self::parse($this->fetcher->read($source->url, $milliseconds), (bool) $source->excerpt_allowed);

            return DB::transaction(function () use ($source, $topics): int {
                $query = DB::table('cms_sources')->where('id', $source->id);
                $current = (clone $query)->lockForUpdate()->firstOrFail();
                if (! $current->active || $current->url !== $source->url || $source->excerpt_allowed !== $current->excerpt_allowed) {
                    return 0;
                }
                $count = $topics === [] ? 0 : DB::table('cms_topics')->insertOrIgnore(array_map(
                    static fn (array $item) => $item + ['source_id' => $source->id, 'created_at' => now()], $topics));
                $query->update(['checked_at' => now(), 'last_error' => null]);
                Cms::audit('feed.read', detail: $source->id.' · '.$count);

                return $count;
            }, 3);
        } catch (RuntimeException $error) {
            $code = in_array($error->getMessage(), ['source_network_denied', 'source_dns_unavailable', 'source_transport_unavailable',
                'source_request_failed', 'source_address_denied', 'source_xml_denied', 'source_xml_invalid'], true) ? $error->getMessage() : 'source_failed';
            DB::table('cms_sources')->where('id', $source->id)->update(['checked_at' => now(), 'last_error' => $code]);
            Cms::audit('feed.error', detail: $source->id.' · '.$code);

            return 0;
        }
    }

    public function tick(int|float $deadline): void
    {
        if (empty(Cms::settings()['import']) || $deadline - hrtime(true) < 4_000_000_000) {
            return;
        }
        $source = DB::table('cms_sources')->where(['active' => true, 'kind' => 'feed'])->where(fn ($query) => $query
            ->whereNull('next_at')->orWhere('next_at', '<=', now()))->orderBy('next_at')->orderBy('id')->first();
        if ($source) {
            $this->pull($source, 3500);
        }
    }
}
