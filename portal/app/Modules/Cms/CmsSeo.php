<?php

namespace App\Modules\Cms;

use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use stdClass;

final class CmsSeo
{
    public static function article(stdClass $article, array $body, ?stdClass $author, Collection $media): array
    {
        $url = CmsRead::url($article);
        $cover = $media->get($body['share_image'] ?? $body['cover'] ?? '');
        $image = $cover ? route('cms.media', [$cover->public_id, 1600]) : null;
        $canonical = CmsRead::localUrl($body['canonical'] ?? null) ?? $url;
        $schemaType = Cms::TYPES[$article->type][2];
        $graph = [['@type' => 'BreadcrumbList', 'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Strona główna', 'item' => route('home')],
            ['@type' => 'ListItem', 'position' => 2, 'name' => Cms::SECTIONS[$article->section], 'item' => route('cms.index', $article->section)],
            ['@type' => 'ListItem', 'position' => 3, 'name' => $article->title, 'item' => $url],
        ]]];
        if ($schemaType && empty($body['demo'])) {
            $item = array_filter([
                '@type' => $schemaType, 'mainEntityOfPage' => $canonical, 'headline' => $article->title,
                'description' => $body['lead'], 'image' => $image,
                'datePublished' => CarbonImmutable::parse($article->first_published_at, 'UTC')->toIso8601String(),
                'dateModified' => CarbonImmutable::parse($article->updated_content_at, 'UTC')->toIso8601String(),
                'author' => $author ? ['@type' => 'Person', 'name' => $author->display_name, 'url' => route('cms.author', $author->slug)] : null,
            ]);
            if ($schemaType === 'Event') {
                $event = $body['event'];
                $item += array_filter([
                    'name' => $article->title,
                    'startDate' => CarbonImmutable::parse($event['starts_utc'], 'UTC')->toIso8601String(),
                    'endDate' => $event['ends_utc'] ? CarbonImmutable::parse($event['ends_utc'], 'UTC')->toIso8601String() : null,
                    'eventStatus' => 'https://schema.org/'.match ($event['state']) {
                        'cancelled' => 'EventCancelled', 'rescheduled' => 'EventRescheduled', default => 'EventScheduled',
                    },
                    'location' => ['@type' => 'Place', 'name' => $event['venue'], 'address' => $event['address'] ?? $event['venue']],
                    'organizer' => ['@type' => 'Organization', 'name' => $event['organizer']],
                ]);
            }
            $graph[] = $item;
        }
        $faq = [];
        foreach ($body['blocks'] as $block) {
            if ($block['type'] === 'faq') {
                foreach (array_chunk($block['items'], 2) as [$question, $answer]) {
                    $faq[] = ['@type' => 'Question', 'name' => $question, 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $answer]];
                }
            }
        }
        if ($faq && $article->type === 'guide' && ! empty($body['sensitive']) && empty($body['demo'])) {
            $graph[] = ['@type' => 'FAQPage', 'mainEntity' => $faq];
        }

        return [
            'title' => ($body['meta_title'] ?? null) ?: $article->title,
            'description' => ($body['meta_description'] ?? null) ?: $body['lead'],
            'og_title' => ($body['og_title'] ?? null) ?: $article->title, 'og_description' => ($body['og_description'] ?? null) ?: $body['lead'],
            'canonical' => $canonical, 'image' => $image, 'schema' => ['@context' => 'https://schema.org', '@graph' => $graph],
        ];
    }
}
