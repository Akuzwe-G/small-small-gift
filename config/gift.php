<?php

return [
    'emails' => array_values(array_filter(array_map(fn ($email) => strtolower(trim($email)), [env('GIFT_SENDER_EMAIL', ''), env('GIFT_RECIPIENT_EMAIL', '')]))),
    'send_mail' => env('GIFT_SEND_MAIL', false),
];
