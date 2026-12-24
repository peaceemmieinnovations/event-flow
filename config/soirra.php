<?php

return [
    /*
    | Soirra owner accounts. These emails are promoted to super_admin once
    | the email is verified (Google sign-in or a verified account), and any
    | existing account with one of these emails is promoted by migration.
    | Override in production with SOIRRA_OWNER_EMAILS (comma separated).
    */
    'owner_emails' => array_values(array_filter(array_map(
        fn (string $email): string => strtolower(trim($email)),
        explode(',', (string) env('SOIRRA_OWNER_EMAILS', 'peaceemmieinnovations@gmail.com,peacefolorunso86@gmail.com')),
    ))),
];
