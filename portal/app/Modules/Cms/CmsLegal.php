<?php

namespace App\Modules\Cms;

use Illuminate\Support\Facades\DB;

final class CmsLegal
{
    // Account consent receipts keep the original version label. Only a public,
    // reviewed edition can become the current registration document.
    public static function account(): array
    {
        $fallback = (array) config('accounts.legal');
        if (empty(Cms::settings()['legal'])) {
            return $fallback;
        }
        foreach (['terms', 'privacy'] as $name) {
            $document = DB::table('cms_legal_editions as edition')
                ->join('cms_publications as page', 'page.revision_id', '=', 'edition.revision_id')
                ->leftJoin('cms_categories as category', 'category.id', '=', 'page.category_id')
                ->where('page.is_demo', false)
                ->where(fn ($query) => $query->whereNull('page.category_id')->orWhere('category.visible', true))
                ->where('edition.document', $name)->where('edition.effective_at', '<=', now())
                ->orderByDesc('edition.effective_at')->orderByDesc('edition.revision_id')
                ->first(['edition.version_label', 'page.slug', 'page.section']);
            if ($document && preg_match('/\A[\w.-]{1,50}\z/D', $document->version_label)) {
                $fallback[$name] = ['version' => $document->version_label, 'url' => route('cms.show', [$document->section, $document->slug]), 'managed' => true];
            }
        }

        return $fallback;
    }

    public static function proof(array $documents): string
    {
        return hash_hmac('sha256', Cms::json($documents), (string) config('app.key'));
    }
}
