<?php

return [

    // Bot Telegram: buat lewat @BotFather, lalu ambil chat_id grup/pribadi (lihat README).
    'telegram' => [
        'token' => env('TELEGRAM_BOT_TOKEN'),
        'chat_id' => env('TELEGRAM_CHAT_ID'),
    ],

    // WhatsApp gateway Fonnte (https://fonnte.com). Token dari dashboard perangkat Fonnte.
    'fonnte' => [
        'token' => env('FONNTE_TOKEN'),
    ],

    // API tiruan khusus development. Tidak pernah aktif di produksi.
    'dev_dummy' => [
        'enabled' => env('DEV_DUMMY_API', false),
        'payment_driver' => env('PAYMENT_DRIVER', 'manual'),
        'courier_driver' => env('COURIER_DRIVER', 'manual'),
    ],

];
