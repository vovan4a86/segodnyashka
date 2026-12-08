<?php

return [

    // Российские источники (RSS). Любой можно отключить или добавить свой.
    // topics — slug'и интересов, к которым источник относится «по умолчанию».
    'feeds' => [
        ['name' => 'РИА Новости',   'url' => 'https://ria.ru/export/rss2/archive/index.xml',            'topics' => []],
        ['name' => 'ТАСС',          'url' => 'https://tass.ru/rss/v2.xml',                              'topics' => []],
        ['name' => 'Лента.ру',      'url' => 'https://lenta.ru/rss/news',                               'topics' => []],
        ['name' => 'Коммерсантъ',   'url' => 'https://www.kommersant.ru/RSS/news.xml',                  'topics' => ['business']],
        ['name' => 'РБК',           'url' => 'https://rssexport.rbc.ru/rbcnews/news/30/full.rss',       'topics' => ['business']],
        ['name' => 'Хабр',          'url' => 'https://habr.com/ru/rss/articles/',                       'topics' => ['tech']],
        ['name' => 'N+1',           'url' => 'https://nplus1.ru/rss',                                   'topics' => ['science']],
        ['name' => 'Чемпионат',     'url' => 'https://www.championat.com/rss/news/',                    'topics' => ['sport']],
        ['name' => 'Игромания',     'url' => 'https://www.igromania.ru/rss/news.xml',                   'topics' => ['games']],
    ],

    'cache_minutes' => 20,
    'max_age_days' => 7,
    'http_timeout' => 8,
    'user_agent' => 'Segodnyashka/1.0 (+personal dashboard)',
];
