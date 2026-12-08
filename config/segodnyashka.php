<?php

return [

    'name' => 'Сегодняшка',
    'tagline' => 'Ваш день на одной странице',
    'description' => 'Сегодняшка — персональный кабинет с плитками: привычки, календарь, новости по вашим интересам и развлечения на каждый день.',

    'default_timezone' => env('APP_USER_TIMEZONE', 'Europe/Moscow'),

    'timezones' => [
        'Europe/Kaliningrad' => 'Калининград (UTC+2)',
        'Europe/Moscow' => 'Москва (UTC+3)',
        'Europe/Samara' => 'Самара (UTC+4)',
        'Asia/Yekaterinburg' => 'Екатеринбург (UTC+5)',
        'Asia/Omsk' => 'Омск (UTC+6)',
        'Asia/Krasnoyarsk' => 'Красноярск (UTC+7)',
        'Asia/Irkutsk' => 'Иркутск (UTC+8)',
        'Asia/Yakutsk' => 'Якутск (UTC+9)',
        'Asia/Vladivostok' => 'Владивосток (UTC+10)',
        'Asia/Magadan' => 'Магадан (UTC+11)',
        'Asia/Kamchatka' => 'Камчатка (UTC+12)',
    ],

    // Сколько интересов можно выбрать.
    'max_interests' => 8,
    'min_interests' => 1,

    // Сколько активных привычек можно создать.
    'max_habits' => 20,

    // Для дисклеймеров в интерфейсе.
    'disclaimers' => [
        'entertainment' => 'Гороскоп, Таро и «установка дня» — развлекательный контент. Это не прогноз и не совет.',
        'news' => 'Новости взяты из внешних источников. Ссылки ведут на оригинальные публикации.',
    ],
];
