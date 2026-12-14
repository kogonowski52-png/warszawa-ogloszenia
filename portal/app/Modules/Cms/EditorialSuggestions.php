<?php

namespace App\Modules\Cms;

/**
 * An adapter may propose a draft from reviewed sources. The workflow retains
 * publication and the editor's decision independently of the adapter.
 */
interface EditorialSuggestions
{
    /**
     * @param  list<array{title:string,url:string,usage_rules:string,licence:string}>  $reviewedSources
     * @return array{title:string,lead:string,blocks:array,sources:array,topics:list<string>,reference:string}
     */
    public function suggest(string $topic, array $reviewedSources): array;
}
