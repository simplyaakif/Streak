<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Redirect Domains
    |--------------------------------------------------------------------------
    |
    | These domains are the domains that OAuth clients are permitted to use
    | for redirect URIs. Each domain should be specified with its scheme
    | and host. Domains not in this list will raise validation errors.
    |
    | An "*" may be used to allow all domains. It is required for clients
    | that redirect to localhost, such as Claude Code. Set MCP_REDIRECT_DOMAINS
    | to a comma-separated list (or "*") to override the defaults below.
    |
    */

    'redirect_domains' => array_values(array_filter(array_map('trim', explode(',', env(
        'MCP_REDIRECT_DOMAINS',
        'https://claude.ai,https://claude.com,https://chatgpt.com,https://chat.openai.com'
    ))))),

];
