<?php

return [
    'test_mail' => (bool) env('PORTAL_CMS_TEST_MAIL', false),
    'newsletter_batch' => min(25, max(1, (int) env('PORTAL_CMS_NEWSLETTER_BATCH', 8))),
];
