<?php
defined( 'ABSPATH' ) || exit;
// Auto-generated. Do not edit by hand.

return array(
    'source_url' => 'MANUAL (provider docs)',
    'fetched_at' => '2026-10-29T07:07:00+00:00',
    'checksum' => 'sha256:2a680bba9066f4113341bf05c1e9b4413fc9ea6cc70c0d976243b38a182b39bf',
    'note' => 'Binds ua-seo-crawlers.php tokens to the bot-ip-ranges provider that owns them. Only ahrefs and barkrowler publish ranges; majestic, moz, screamingfrog and semrush are mapped so their crawlers cannot verify against someone else\'s list.',
    'providers' => array(
        'ahrefs' => array(
            'tokens' => array(
                'AhrefsBot',
            ),
        ),
        'barkrowler' => array(
            'tokens' => array(
                'Barkrowler',
            ),
        ),
        'majestic' => array(
            'tokens' => array(
                'MJ12bot',
            ),
        ),
        'moz' => array(
            'tokens' => array(
                'DotBot',
            ),
        ),
        'screamingfrog' => array(
            'tokens' => array(
                'Screaming Frog SEO Spider',
            ),
        ),
        'semrush' => array(
            'tokens' => array(
                'SemrushBot',
            ),
        ),
    ),
);
