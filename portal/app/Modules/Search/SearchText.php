<?php

namespace App\Modules\Search;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class SearchText
{
    /** @var list<string> */
    private const CONNECTORS = ['do', 'w', 'na', 'z', 'i', 'dla', 'o', 'po'];

    public static function fold(string $text): string
    {
        return trim(preg_replace('/[^a-z0-9]+/', ' ', strtolower(Str::ascii($text, 'pl'))) ?? '');
    }

    /** @return list<list<string>> */
    public function groups(string $phrase): array
    {
        $normalized = self::fold($phrase);
        if ($normalized === '') {
            return [];
        }
        $dictionary = Cache::remember('search.synonyms', 300, static fn () => DB::table('search_synonyms')->pluck('equivalents', 'phrase')->all());
        if (isset($dictionary[$normalized]) && str_contains($normalized, ' ')) {
            return [json_decode($dictionary[$normalized], true, flags: JSON_THROW_ON_ERROR)];
        }
        $groups = [];
        foreach (array_slice(array_unique(explode(' ', $normalized)), 0, 7) as $token) {
            if (in_array($token, self::CONNECTORS, true)) {
                continue;
            }
            $groups[] = isset($dictionary[$token]) ? json_decode($dictionary[$token], true, flags: JSON_THROW_ON_ERROR) : [$token];
        }

        return $groups;
    }

    /** @param list<list<string>> $groups */
    public function booleanQuery(array $groups): string
    {
        $expression = [];
        foreach ($groups as $group) {
            $variants = array_slice(array_filter($group, static fn (string $term) => strlen($term) >= 2), 0, 6);
            if ($variants === []) {
                continue;
            }
            $tokens = array_map(static fn (string $term) => str_contains($term, ' ') ? '"'.$term.'"' : (strlen($term) === 2 ? 'kod'.$term : $term.'*'), $variants);
            $expression[] = count($tokens) > 1 ? '+('.implode(' ', $tokens).')' : '+'.$tokens[0];
        }

        return implode(' ', $expression);
    }

    public function alternative(string $phrase): ?string
    {
        $groups = $this->groups($phrase);
        if (count($groups) !== 1) {
            return null;
        }
        $normalized = self::fold($phrase);
        foreach ($groups[0] as $variant) {
            if ($variant !== $normalized && strlen($variant) >= 3) {
                return $variant;
            }
        }

        return null;
    }

    public static function safeMetric(string $value): ?string
    {
        $value = trim($value);
        // Keep aggregate linguistic terms. Reject addresses, phone-like strings and contact details.
        if (preg_match('/\A[\p{L} -]{3,48}\z/uD', $value) !== 1 || preg_match('/\b(ul|ulica|aleja|mieszkanie nr)\b/ui', $value)) {
            return null;
        }

        return self::fold($value);
    }
}
