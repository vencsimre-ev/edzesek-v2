<?php

return [
    'accepted' => 'A(z) :attribute elfogadása kötelező.',
    'date_format' => 'A(z) :attribute dátumot és óra:perc értéket tartalmazzon (például 2026-11-05T18:00).',
    'enum' => 'A(z) :attribute értéke érvénytelen.',
    'in' => 'A(z) :attribute értéke érvénytelen.',
    'missing' => 'A(z) :attribute mező nem küldhető be.',
    'integer' => 'A(z) :attribute egész szám legyen.',
    'required' => 'A(z) :attribute megadása kötelező.',
    'string' => 'A(z) :attribute szöveg legyen.',
    'email' => 'A(z) :attribute érvényes e-mail cím legyen.',
    'confirmed' => 'A(z) :attribute megerősítése nem egyezik.',
    'unique' => 'A(z) :attribute már használatban van.',
    'min' => ['numeric' => 'A(z) :attribute legalább :min legyen.', 'string' => 'A(z) :attribute legalább :min karakter legyen.'],
    'max' => ['numeric' => 'A(z) :attribute legfeljebb :max lehet.', 'string' => 'A(z) :attribute legfeljebb :max karakter lehet.'],
    'attributes' => [
        'privacy_accepted' => 'adatkezelési tájékoztató', 'terms_accepted' => 'részvételi feltételek',
        'name' => 'név', 'email' => 'e-mail cím', 'password' => 'jelszó',
        'approval_status' => 'jóváhagyási állapot', 'per_page' => 'oldalméret', 'page' => 'oldalszám',
        'password_confirmation' => 'jelszó megerősítése', 'token' => 'visszaállító kód',
        'participant_id' => 'résztvevő', 'participant_search' => 'névkeresés',
        'submission_id' => 'küldésazonosító', 'participants_page' => 'résztvevőlista oldalszáma',
        'title' => 'cím', 'location' => 'helyszín', 'price_huf' => 'ár (Ft)',
        'starts_at' => 'kezdési időpont', 'ends_at' => 'befejezési időpont',
        'starts_from' => 'kezdőidőpont alsó határa', 'starts_before' => 'kezdőidőpont felső határa',
        'status' => 'állapot', 'created_by' => 'létrehozó', 'cancellation_reason' => 'elmaradás indoka',
    ],
];
