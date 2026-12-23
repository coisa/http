<?php

declare(strict_types=1);

namespace CoiSA\Http\Test\Regression;

use CoiSA\Http\Message\BaseUriFactory;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\UriFactoryInterface;
use Psr\Http\Message\UriInterface;
use Zend\Diactoros\Uri;

final class BaseUriFactoryTest extends TestCase
{
    public function testJoinsRequestedPathsWithoutChangingTheBase(): void
    {
        foreach (['https://example.invalid/api', 'https://example.invalid/api/'] as $base) {
            $uri = new Uri($base);
            $inner = new class implements UriFactoryInterface {
                public $received;
                public function createUri(string $uri = ''): UriInterface
                {
                    $this->received = $uri;
                    return new Uri($uri);
                }
            };
            $factory = new BaseUriFactory($uri, $inner);
            $cases = [
                '/items' => '/items',
                'items' => '/items',
                '' => '/',
                '/items?q=test' => '/items?q=test',
            ];
            foreach ($cases as $path => $suffix) {
                $expected = 'https://example.invalid/api' . $suffix;
                self::assertSame($expected, (string) $factory->createUri($path));
                self::assertSame($expected, $inner->received);
                self::assertSame($base, (string) $uri);
            }
        }
    }
}
