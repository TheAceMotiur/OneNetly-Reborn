<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Billable metrics
    |--------------------------------------------------------------------------
    |
    | Every outbound action that costs the platform money at a provider is
    | counted here. "unit_cost_micros" is only used for the spend estimate
    | shown to customers (one dollar is one million micros).
    |
    | Plan limits live on the plans table in the "usage_limits" column. A
    | limit of zero means unlimited; a missing metric falls back to defaults
    | below, which are unlimited so existing workspaces keep working.
    |
    */

    'metrics' => [
        'whatsapp_message' => [
            'label' => 'WhatsApp messages',
            'description' => 'Outbound WhatsApp Cloud API messages, including campaign and automation sends.',
            'unit_cost_micros' => 25000,
        ],
        'facebook_message' => [
            'label' => 'Facebook messages',
            'description' => 'Messenger replies, comment replies and private replies.',
            'unit_cost_micros' => 0,
        ],
        'instagram_message' => [
            'label' => 'Instagram messages',
            'description' => 'Direct message replies and comment replies.',
            'unit_cost_micros' => 0,
        ],
        'twitter_post' => [
            'label' => 'X posts',
            'description' => 'Published posts. Posts that contain a link cost the provider more.',
            'unit_cost_micros' => 15000,
            'link_cost_micros' => 200000,
        ],
        'email_sent' => [
            'label' => 'Emails sent',
            'description' => 'Campaign email delivered through your SMTP server.',
            'unit_cost_micros' => 0,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Fallback limits
    |--------------------------------------------------------------------------
    |
    | Used when none of the customer\'s active plans declares a limit for a
    | metric. Zero keeps the metric unlimited.
    |
    */

    'defaults' => [
        'whatsapp_message' => 0,
        'facebook_message' => 0,
        'instagram_message' => 0,
        'twitter_post' => 0,
        'email_sent' => 0,
    ],

];
