<?php

namespace App\Modules\Cms;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class CmsData
{
    public const BLOCKS = [
        'paragraph' => 'Akapit', 'heading' => 'Nagłówek', 'list' => 'Lista', 'quote' => 'Cytat',
        'image' => 'Zdjęcie', 'gallery' => 'Galeria', 'table' => 'Tabela', 'divider' => 'Separator',
        'info' => 'Informacja', 'warning' => 'Ostrzeżenie', 'cta' => 'Przycisk',
        'company' => 'Karta firmy', 'listing' => 'Karta ogłoszenia', 'related' => 'Powiązane oferty',
        'request' => 'Karta zlecenia', 'video' => 'Film', 'toc' => 'Spis treści', 'faq' => 'FAQ',
        'ad' => 'Powierzchnia reklamowa', 'sponsor' => 'Informacja o sponsorze',
    ];

    public const ACTIONS = ['listing' => 'Dodaj ogłoszenie', 'request' => 'Dodaj zlecenie', 'companies' => 'Katalog firm',
        'pricing' => 'Cennik', 'help' => 'Centrum pomocy'];

    public const EVENT_STATES = ['upcoming' => 'Zaplanowane', 'cancelled' => 'Odwołane', 'rescheduled' => 'Przełożone', 'finished' => 'Zakończone'];

    public static function from(array $input, string $type, array $previous = [], bool $seo = false): array
    {
        $input = array_replace($previous, $input);
        if (is_array($input['event'] ?? null)) {
            unset($input['event']['state'], $input['event']['starts_utc'], $input['event']['ends_utc']);
        }
        if (is_array($input['legal'] ?? null)) {
            unset($input['legal']['effective_utc']);
        }
        $data = Validator::make($input, [
            'title' => 'required|string|max:160',
            'subtitle' => 'nullable|string|max:150',
            'lead' => 'nullable|string|max:500',
            'slug' => ['nullable', 'string', 'max:90', 'regex:/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/D'],
            'cover' => 'nullable|ulid', 'share_image' => 'nullable|ulid',
            'category_id' => ['nullable', 'integer', Rule::exists('cms_categories', 'id')],
            'location_id' => ['nullable', 'integer', Rule::exists('locations', 'id')->where('is_active', 1)],
            'author_id' => ['nullable', 'integer', Rule::exists('cms_authors', 'id')],
            'tags' => 'nullable|array|list|max:12',
            'tags.*' => ['required', 'integer', 'distinct', Rule::exists('cms_tags', 'id')],
            'blocks' => 'nullable|array|list|max:70',
            'blocks.*' => 'required|array:type,text,caption,items,rows,media,url,action,reference,provider,video_id,level',
            'blocks.*.type' => ['required', Rule::in(array_keys(self::BLOCKS))],
            'blocks.*.text' => 'nullable|string|max:6000',
            'blocks.*.caption' => 'nullable|string|max:240',
            'blocks.*.items' => 'nullable|array|list|max:16',
            'blocks.*.items.*' => 'required|string|max:480',
            'blocks.*.rows' => 'nullable|array|list|max:16',
            'blocks.*.rows.*' => 'required|array|list|between:2,8',
            'blocks.*.rows.*.*' => 'required|string|max:280',
            'blocks.*.media' => 'nullable|array|list|max:12',
            'blocks.*.media.*' => 'required|ulid',
            'blocks.*.url' => 'nullable|string|max:500',
            'blocks.*.action' => ['nullable', Rule::in(array_keys(self::ACTIONS))],
            'blocks.*.reference' => 'nullable|ulid',
            'blocks.*.provider' => 'nullable|in:youtube,vimeo',
            'blocks.*.video_id' => 'nullable|string|max:20',
            'blocks.*.level' => 'nullable|integer|in:2,3',
            'sources' => 'nullable|array|list|max:12',
            'sources.*' => 'required|array:name,url',
            'sources.*.name' => 'required|string|max:130',
            'sources.*.url' => 'required|string|max:500',
            'related' => 'nullable|array|list|max:12',
            'related.*' => 'ulid|distinct',
            'local_related' => 'nullable|boolean',
            'sensitive' => 'nullable|boolean',
            'featured' => 'nullable|boolean',
            'demo' => 'nullable|boolean',
            'ads' => 'nullable|boolean',
            'meta_title' => 'nullable|string|max:70',
            'meta_description' => 'nullable|string|max:170',
            'canonical' => 'nullable|string|max:500',
            'robots' => 'nullable|in:index,noindex',
            'keywords' => 'nullable|string|max:220',
            'og_title' => 'nullable|string|max:80',
            'og_description' => 'nullable|string|max:180',
            'event' => 'nullable|array:organizer,venue,address,starts,ends,offset,end_offset,status,price,website,tickets,repeat',
            'event.organizer' => 'nullable|string|max:160',
            'event.venue' => 'nullable|string|max:150',
            'event.address' => 'nullable|string|max:240',
            'event.starts' => 'nullable|date_format:Y-m-d\TH:i',
            'event.ends' => 'nullable|date_format:Y-m-d\TH:i',
            'event.offset' => 'nullable|in:+01:00,+02:00',
            'event.end_offset' => 'nullable|in:+01:00,+02:00',
            'event.status' => ['nullable', Rule::in(array_keys(self::EVENT_STATES))],
            'event.price' => 'nullable|string|max:85',
            'event.website' => 'nullable|string|max:500',
            'event.tickets' => 'nullable|string|max:500',
            'event.repeat' => 'nullable|string|max:150',
            'legal' => 'nullable|array:document,version,effective,offset',
            'legal.document' => ['nullable', Rule::in(array_keys(Cms::LEGAL))],
            'legal.version' => 'nullable|string|max:50',
            'legal.effective' => 'nullable|date_format:Y-m-d\TH:i',
            'legal.offset' => 'nullable|in:+01:00,+02:00',
        ])->validate();

        $data['slug'] ??= Str::slug($data['title']);
        if ($data['slug'] === '') {
            throw ValidationException::withMessages(['slug' => 'Podaj krótki adres złożony z liter, cyfr i łączników.']);
        }
        $data['slug'] = rtrim(Str::limit($data['slug'], 90, ''), '-');
        if (! $seo) {
            $keys = ['meta_title', 'meta_description', 'canonical', 'robots', 'keywords', 'og_title', 'og_description', 'share_image'];
            $data = Arr::except($data, $keys) + Arr::only($previous, $keys);
        }
        $data['canonical'] = self::url($data['canonical'] ?? null, 'canonical', true);
        $data['sources'] = array_values($data['sources'] ?? []);
        foreach ($data['sources'] as $index => &$source) {
            $source['url'] = self::url($source['url'], "sources.$index.url");
        }
        unset($source);
        $data['blocks'] = self::blocks($data['blocks'] ?? []);
        if ($type === 'event') {
            $event = $data['event'] ?? [];
            $event['state'] = $event['status'] ?? 'upcoming';
            $event['starts_utc'] = Cms::at($event['starts'] ?? null, $event['offset'] ?? null, 'event.starts')?->toDateTimeString();
            $event['ends_utc'] = Cms::at($event['ends'] ?? null, $event['end_offset'] ?? null, 'event.ends')?->toDateTimeString();
            if ($event['ends_utc'] && (! $event['starts_utc'] || $event['ends_utc'] < $event['starts_utc'])) {
                throw ValidationException::withMessages(['event.ends' => 'Koniec wydarzenia musi następować po rozpoczęciu.']);
            }
            foreach (['website', 'tickets'] as $link) {
                $event[$link] = self::url($event[$link] ?? null, 'event.'.$link);
            }
            $data['event'] = $event;
        } else {
            unset($data['event']);
        }
        if ($type === 'legal') {
            $legal = $data['legal'] ?? [];
            $legal['effective_utc'] = Cms::at($legal['effective'] ?? null, $legal['offset'] ?? null, 'legal.effective')?->toDateTimeString();
            $data['legal'] = $legal;
        } else {
            unset($data['legal']);
        }
        $data['demo'] = (bool) ($previous['demo'] ?? false);
        $data['provenance'] = $previous['provenance'] ?? ['origin' => 'manual'];

        return $data;
    }

    private static function blocks(array $blocks): array
    {
        foreach ($blocks as $index => &$block) {
            $type = $block['type'];
            $value = match ($type) {
                'paragraph', 'info', 'warning' => ! empty($block['text']),
                'heading', 'quote' => ! empty($block['text']),
                'list', 'faq' => ! empty($block['items']) && ($type !== 'faq' || count($block['items']) % 2 === 0),
                'image', 'gallery' => ! empty($block['media']) && ($type !== 'image' || count($block['media']) === 1),
                'table' => count($block['rows'] ?? []) >= 2 && count(array_unique(array_map(count(...), $block['rows']))) === 1,
                'cta' => ! empty($block['text']) && (! empty($block['action']) || ! empty($block['url'])),
                'company', 'listing', 'request' => ! empty($block['reference']),
                'video' => match ($block['provider'] ?? null) {
                    'youtube' => preg_match('/\A[A-Za-z0-9_-]{11}\z/D', $block['video_id'] ?? '') === 1,
                    'vimeo' => preg_match('/\A[1-9][0-9]{5,11}\z/D', $block['video_id'] ?? '') === 1,
                    default => false,
                },
                default => true,
            };
            if (! $value) {
                throw ValidationException::withMessages(["blocks.$index" => 'Uzupełnij wymagane pola bloku '.($index + 1).'.']);
            }
            $block['url'] = self::url($block['url'] ?? null, "blocks.$index.url", true);
        }

        return array_values($blocks);
    }

    private static function url(?string $url, string $field, bool $local = false): ?string
    {
        $safe = Cms::url($url, $local);
        if ($url !== null && $safe === null) {
            throw ValidationException::withMessages([$field => 'Podaj bezpieczny adres HTTPS lub ścieżkę w portalu.']);
        }

        return $safe;
    }

    /** @return list<string> */
    public static function media(array $body): array
    {
        $ids = array_filter([$body['cover'] ?? null, $body['share_image'] ?? null]);
        foreach ($body['blocks'] as $block) {
            $ids = array_merge($ids, $block['media'] ?? []);
        }

        return array_values(array_unique($ids));
    }

    public static function text(array $body): string
    {
        $text = [$body['subtitle'] ?? '', $body['keywords'] ?? ''];
        foreach ($body['blocks'] as $part) {
            $text[] = $part['text'] ?? '';
            $text[] = implode(' ', $part['items'] ?? []);
        }

        return mb_substr(implode(' ', $text), 20000);
    }

    public static function assertPublishable(string $type, array $body): void
    {
        if ($body['blocks'] === [] || empty($body['lead'])) {
            throw ValidationException::withMessages(['blocks' => 'Przed publikacją zapisz lead i treść.']);
        }
        if ($type === 'event' && (empty($body['event']['starts_utc']) || empty($body['event']['venue'])
            || empty($body['event']['organizer']) || empty($body['sources']))) {
            throw ValidationException::withMessages(['event.starts' => 'Wydarzenie wymaga organizatora, miejsca, terminu i źródła.']);
        }
        if ($type === 'legal' && (empty($body['legal']['version']) || empty($body['legal']['document']) || empty($body['legal']['effective_utc']))) {
            throw ValidationException::withMessages(['legal.version' => 'Wpisz typ dokumentu, numer wersji i termin obowiązywania.']);
        }
        if (! empty($body['category_id']) && ! DB::table('cms_categories')->where(['id' => $body['category_id'], 'visible' => true])->exists()) {
            throw ValidationException::withMessages(['category_id' => 'Wybierz widoczną kategorię redakcyjną.']);
        }
    }
}
