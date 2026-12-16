<?php

namespace App\Modules\Cms;

interface CmsFeedFetcher
{
    public function read(string $url, int $timeoutMilliseconds): string;
}
