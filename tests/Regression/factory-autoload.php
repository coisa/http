<?php

declare(strict_types=1);

require dirname(__DIR__, 2) . '/vendor/autoload.php';

foreach ([
    \CoiSA\Http\Handler\GuzzleHandlerFactory::class,
    \CoiSA\Http\Handler\HttpPlugHandlerFactory::class,
    \CoiSA\Http\Handler\MiddlewareHandlerFactory::class,
    \CoiSA\Http\Handler\PsrHttpClientHandlerFactory::class,
    \CoiSA\Http\Message\UploadedFile\FilterFactory::class,
] as $factory) {
    if (!class_exists($factory)) {
        throw new RuntimeException('Public factory cannot be autoloaded: ' . $factory);
    }
    new $factory();
}

echo "All five public factories autoload and construct.\n";
