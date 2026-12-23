<?php

declare(strict_types=1);

namespace CoiSA\Http\Test\Regression;

use CoiSA\Http\Middleware\SendHeadersMiddleware;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use RuntimeException;
use Zend\Diactoros\Response;
use Zend\Diactoros\ServerRequest;

final class OutputBufferFailureTest extends TestCase
{
    public function testFailuresPreserveOuterBufferAndSuccessEmitsOnce(): void
    {
        $baseline = ob_get_level();
        ob_start();
        $entry = ob_get_level();
        echo 'outer:';
        try {
            $exception = new RuntimeException('Synthetic handler failure');
            $handler = new class($exception) implements RequestHandlerInterface {
                private $exception;
                public function __construct(RuntimeException $exception)
                {
                    $this->exception = $exception;
                }
                public function handle(ServerRequestInterface $request): ResponseInterface
                {
                    echo 'discarded';
                    throw $this->exception;
                }
            };
            $middleware = new SendHeadersMiddleware();
            for ($i = 0; $i < 2; ++$i) {
                try {
                    $middleware->process(new ServerRequest(), $handler);
                    self::fail('Expected handler exception');
                } catch (RuntimeException $caught) {
                    self::assertSame($exception, $caught);
                }
                self::assertSame($entry, ob_get_level());
                self::assertSame('outer:', ob_get_contents());
            }
            $response = new Response();
            $response->getBody()->write('ok');
            $success = new class($response) implements RequestHandlerInterface {
                private $response;
                public function __construct(ResponseInterface $response)
                {
                    $this->response = $response;
                }
                public function handle(ServerRequestInterface $request): ResponseInterface
                {
                    echo (string) $this->response->getBody();
                    return $this->response;
                }
            };
            self::assertSame($response, $middleware->process(new ServerRequest(), $success));
            self::assertSame($entry, ob_get_level());
            self::assertSame('outer:ok', ob_get_contents());
        } finally {
            while (ob_get_level() > $baseline) {
                ob_end_clean();
            }
        }
    }
}
