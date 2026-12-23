<?php

declare(strict_types=1);

namespace CoiSA\Http\Test\Regression;

use CoiSA\Http\Middleware\MiddlewareAggregator;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use RuntimeException;
use Zend\Diactoros\Response;
use Zend\Diactoros\ServerRequest;

final class MiddlewareReuseTest extends TestCase
{
    public function testEveryInvocationRestartsAfterEarlyReturnExceptionAndFullPass(): void
    {
        $events = [];
        $middleware = new class($events) implements MiddlewareInterface {
            private $events;
            public $mode = 'return';
            public $exception;
            public function __construct(array &$events)
            {
                $this->events =& $events;
                $this->exception = new RuntimeException('synthetic');
            }
            public function process(
                ServerRequestInterface $request,
                RequestHandlerInterface $handler
            ): ResponseInterface {
                $this->events[] = 'first';
                if ($this->mode === 'throw') {
                    throw $this->exception;
                }
                if ($this->mode === 'return') {
                    return new Response();
                }
                return $handler->handle($request);
            }
        };
        $second = new class($events) implements MiddlewareInterface {
            private $events;
            public function __construct(array &$events)
            {
                $this->events =& $events;
            }
            public function process(
                ServerRequestInterface $request,
                RequestHandlerInterface $handler
            ): ResponseInterface {
                $this->events[] = 'second';
                return $handler->handle($request);
            }
        };
        $terminal = new class($events) implements RequestHandlerInterface {
            private $events;
            public function __construct(array &$events)
            {
                $this->events =& $events;
            }
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                $this->events[] = 'terminal';
                return new Response();
            }
        };
        $chain = new MiddlewareAggregator($middleware, $second);
        foreach (['return', 'return', 'throw', 'throw', 'pass', 'pass'] as $mode) {
            $events = [];
            $middleware->mode = $mode;
            try {
                $chain->process(new ServerRequest(), $terminal);
                self::assertNotSame('throw', $mode);
            } catch (RuntimeException $exception) {
                self::assertSame($middleware->exception, $exception);
            }
            self::assertSame($mode === 'pass' ? ['first', 'second', 'terminal'] : ['first'], $events);
        }
    }
}
