<?php
defined( 'ABSPATH' ) || exit;
// Auto-generated. Do not edit by hand.

return array(
    'source_url' => 'MANUAL (provider docs)',
    'fetched_at' => '2026-10-29T07:07:00+00:00',
    'checksum' => 'sha256:7793fc94859c4d700498551617d05e8dac77d5c212a512fd98370047dc04f8ae',
    'note' => 'Binds each ua-search-engines.php token to the bot-ip-ranges provider that owns it. Classifier verifies a search-engine UA only against the ranges of the provider named here; a token absent from this map is still verified against the merged search-engine lookup. Provider keys match the bot-ip-ranges/ file names, and the rDNS provider keys in ua-rdns-suffixes.php.',
    'providers' => array(
        'apple' => array(
            'tokens' => array(
                'Applebot',
                'Applebot-Extended',
            ),
        ),
        'baidu' => array(
            'tokens' => array(
                'Baiduspider',
                'Baiduspider-image',
            ),
        ),
        'bing' => array(
            'tokens' => array(
                'Bingbot',
                'AdIdxBot',
                'BingPreview',
                'MicrosoftPreview',
                'msnbot',
            ),
        ),
        'duckduckgo' => array(
            'tokens' => array(
                'DuckDuckBot',
            ),
        ),
        'google' => array(
            'tokens' => array(
                'Googlebot',
                'Googlebot-Image',
                'Googlebot-News',
                'Googlebot-Video',
                'AdsBot-Google',
                'Mediapartners-Google',
                'Google-InspectionTool',
                'Storebot-Google',
            ),
        ),
        'meta' => array(
            'tokens' => array(
                'facebookexternalhit',
                'meta-externalads',
                'meta-webindexer',
            ),
        ),
        'mojeek' => array(
            'tokens' => array(
                'MojeekBot',
            ),
        ),
        'naver' => array(
            'tokens' => array(
                'NaverBot',
                'Yeti',
            ),
        ),
        'petal' => array(
            'tokens' => array(
                'PetalBot',
            ),
        ),
        'qihoo360' => array(
            'tokens' => array(
                '360Spider',
            ),
        ),
        'seznam' => array(
            'tokens' => array(
                'SeznamBot',
            ),
        ),
        'shenma' => array(
            'tokens' => array(
                'YisouSpider',
            ),
        ),
        'sogou' => array(
            'tokens' => array(
                'Sogou',
                'Sogou web spider',
            ),
        ),
        'yandex' => array(
            'tokens' => array(
                'YandexBot',
                'YandexImages',
                'YandexMobileBot',
            ),
        ),
    ),
);
