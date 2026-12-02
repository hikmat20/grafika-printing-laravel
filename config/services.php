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

];
