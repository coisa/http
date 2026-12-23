<?php

declare(strict_types=1);

use CoiSA\Http\Handler\GuzzleHandlerFactory;
use CoiSA\Http\Handler\HttpPlugHandlerFactory;
use CoiSA\Http\Handler\MiddlewareHandlerFactory;
use CoiSA\Http\Handler\PsrHttpClientHandlerFactory;
use CoiSA\Http\Message\UploadedFile\FilterFactory;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

foreach ([
    GuzzleHandlerFactory::class,
    HttpPlugHandlerFactory::class,
    MiddlewareHandlerFactory::class,
    PsrHttpClientHandlerFactory::class,
    FilterFactory::class,
] as $factory) {
    if (!class_exists($factory)) {
        throw new RuntimeException('Public factory cannot be autoloaded: ' . $factory);
    }
    new $factory();
}

echo "All five public factories autoload and construct.\n";
