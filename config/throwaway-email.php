<?php

declare(strict_types=1);

return [

    /*
    | "block": the validation rule fails on a throwaway address.
    | "report": the rule passes, only the ThrowawayEmailDetected event is sent.
    */
    'mode' => env('THROWAWAY_EMAIL_MODE', 'block'),

    /*
    | Domains always accepted, and domains always refused. An entry covers its
    | subdomains. The most specific entry wins; "allow" wins over "deny" and
    | over the bundled list for the same domain.
    */
    'allow' => [],

    'deny' => [],

];
