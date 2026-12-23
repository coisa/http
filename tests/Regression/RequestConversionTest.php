<?php

declare(strict_types=1);

namespace CoiSA\Http\Test\Regression;

use CoiSA\Http\Application;
use CoiSA\Http\Client\RequestHandlerClient;
use CoiSA\Http\DispatcherInterface;
use PHPUnit\Framework\TestCase;
use Phly\EventDispatcher\EventDispatcher;
use Phly\EventDispatcher\ListenerProvider\AttachableListenerProvider;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use RuntimeException;
use Zend\Diactoros\Request;
use Zend\Diactoros\Response;
use Zend\Diactoros\ServerRequest;
use Zend\Diactoros\Stream;

final class RequestConversionTest extends TestCase
{
    private function handler(): DispatcherInterface
    {
        return new class implements DispatcherInterface {
            public $seen = [];
            public $response;
            public function __construct()
            {
                $this->response = new Response();
            }
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                $this->seen[] = $request;
                return $this->response;
            }
            public function sendRequest(RequestInterface $request): ResponseInterface
            {
                return $this->handle($request);
            }
            public function process(
                ServerRequestInterface $request,
                RequestHandlerInterface $handler
            ): ResponseInterface {
                return $this->handle($request);
            }
        };
    }
    private function requests(): array
    {
        $resource = fopen('php://memory', 'r+');
        fwrite($resource, '{"synthetic":true}');
        rewind($resource);
        $nonSeekable = new class($resource) extends Stream {
            public function isSeekable(): bool
            {
                return false;
            }
            public function seek($offset, $whence = SEEK_SET): void
            {
                throw new RuntimeException('Must not seek');
            }
            public function rewind(): void
            {
                throw new RuntimeException('Must not rewind');
            }
        };
        return [
            (new Request(
                'https://example.invalid/items',
                'POST',
                $nonSeekable,
                ['Content-Type' => 'application/json', 'X-Synthetic' => ['one', 'two']]
            ))->withProtocolVersion('1.0')->withRequestTarget('/custom-target'),
            new Request('https://example.invalid/empty', 'POST', new Stream('php://memory', 'r+')),
            new ServerRequest([], [], 'https://example.invalid/server', 'GET'),
        ];
    }
    private function assertEquivalent(RequestInterface $original, $handler): void
    {
        self::assertCount(1, $handler->seen);
        $actual = $handler->seen[0];
        self::assertInstanceOf(ServerRequestInterface::class, $actual);
        self::assertSame($original->getMethod(), $actual->getMethod());
        self::assertSame((string) $original->getUri(), (string) $actual->getUri());
        self::assertSame($original->getHeaders(), $actual->getHeaders());
        self::assertSame($original->getProtocolVersion(), $actual->getProtocolVersion());
        self::assertSame($original->getRequestTarget(), $actual->getRequestTarget());
        self::assertSame($original->getBody(), $actual->getBody());
        self::assertSame(0, $actual->getBody()->tell());
        if (!$actual->getBody()->isSeekable()) {
            self::assertSame('{"synthetic":true}', $actual->getBody()->getContents());
        }
        if ($original instanceof ServerRequestInterface) {
            self::assertSame($original, $actual);
        }
    }
    public function testClientPreservesAllMessagePropertiesWithoutReadingStreams(): void
    {
        foreach ($this->requests() as $request) {
            $handler = $this->handler();
            self::assertSame($handler->response, (new RequestHandlerClient($handler))->sendRequest($request));
            $this->assertEquivalent($request, $handler);
        }
    }
    public function testApplicationAcceptsOrdinaryAndServerRequestsExactlyOnce(): void
    {
        foreach ($this->requests() as $request) {
            $handler = $this->handler();
            $app = new Application($handler, $handler, new EventDispatcher(new AttachableListenerProvider()));
            self::assertSame($handler->response, $app->sendRequest($request));
            $this->assertEquivalent($request, $handler);
        }
    }
}
