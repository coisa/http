<?php

declare(strict_types=1);

use CoiSA\Http\Application;
use CoiSA\Http\DispatcherInterface;
use CoiSA\Http\Middleware\ErrorHandlerMiddleware;
use Psr\EventDispatcher\EventDispatcherInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Zend\Diactoros\Response;
use Zend\Diactoros\ServerRequest;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

$events = new class implements EventDispatcherInterface {
    public $seen = [];
    public function dispatch(object $event)
    {
        $this->seen[] = $event;
        return $event;
    }
};
$dispatcher = new class implements DispatcherInterface {
    public $exception;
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
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        if ($this->exception) {
            throw $this->exception;
        }

        return new Response();
    }
};
$errorHandler = new class implements RequestHandlerInterface {
    public $seen;
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $this->seen = $request->getAttribute(ErrorHandlerMiddleware::class);
        return new Response();
    }
};
$app = new Application($dispatcher, $errorHandler, $events);
if (!$app->handle(new ServerRequest()) instanceof ResponseInterface) {
    throw new RuntimeException('Normal response missing');
}
$exception = new RuntimeException('Synthetic handler error');
$dispatcher->exception = $exception;
$app->handle(new ServerRequest());
if ($events->seen !== [$exception] || $errorHandler->seen !== $exception) {
    throw new RuntimeException('Error event was not delivered exactly once');
}
echo "PSR dispatcher construction, normal response and error-event delivery passed.\n";
