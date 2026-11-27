<?php

return [

    /*
    | Biznes reytingi ballari. Reytingda faqat premium (pullik) obunadagi
    | bizneslar ko'rinadi, lekin ball hamma bizneslarga yig'ilib boradi.
    */
    'points' => [
        // Premium obuna olgani (har bir to'langan muddat uchun bir marta).
        'premium' => 30,
        // Mahsulot chiqargan har bir kun uchun.
        'production' => 1,
        // Sozlamalarni to'liq sozlagani: mahsulot, xom ashyo va retsept.
        'setup' => 3,
    ],

    // Reyting ro'yxatida nechta biznes ko'rsatiladi.
    'leaderboard_limit' => 100,

];
