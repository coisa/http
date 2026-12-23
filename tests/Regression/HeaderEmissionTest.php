<?php

declare(strict_types=1);

namespace CoiSA\Http\Middleware {
    function header($line, $replace = true, $status = 0): void
    {
        list($name, $value) = explode(': ', $line, 2);
        if ($replace) {
            $GLOBALS['recorded_emission']['headers'][$name] = [];
        }
        $GLOBALS['recorded_emission']['headers'][$name][] = $value;
        if ($status) {
            $GLOBALS['recorded_emission']['status'] = $status;
        }
    }
    function http_response_code($status): void
    {
        $GLOBALS['recorded_emission']['status'] = $status;
    }
}

namespace CoiSA\Http\Test\Regression {
    use CoiSA\Http\Middleware\SendHeadersMiddleware;
    use PHPUnit\Framework\TestCase;
    use Psr\Http\Message\ResponseInterface;
    use Psr\Http\Message\ServerRequestInterface;
    use Psr\Http\Server\RequestHandlerInterface;
    use Zend\Diactoros\Response;
    use Zend\Diactoros\ServerRequest;

    final class HeaderEmissionTest extends TestCase
    {
        private function emit(ResponseInterface $response): void
        {
            $handler = new class($response) implements RequestHandlerInterface {
                private $response;
                public function __construct(ResponseInterface $response)
                {
                    $this->response = $response;
                }
                public function handle(ServerRequestInterface $request): ResponseInterface
                {
                    return $this->response;
                }
            };
            self::assertSame($response, (new SendHeadersMiddleware())->process(new ServerRequest(), $handler));
        }
        public function testEmitsAllHeaderValuesOnceInOrder(): void
        {
            $GLOBALS['recorded_emission'] = ['headers' => ['Link' => ['stale']], 'status' => 200];
            $links = ['</a.css>; rel=preload', '</b.css>; rel=preload'];
            $this->emit(new Response('php://memory', 201, ['Link' => $links, 'X-Synthetic' => ['one']]));
            self::assertSame(['Link' => $links, 'X-Synthetic' => ['one']], $GLOBALS['recorded_emission']['headers']);
            self::assertSame(201, $GLOBALS['recorded_emission']['status']);
        }
        public function testSetsStatusWithAndWithoutHeaders(): void
        {
            foreach ([404, 204, 200] as $status) {
                foreach ([[], ['X-Synthetic' => 'one']] as $headers) {
                    $GLOBALS['recorded_emission'] = ['headers' => [], 'status' => 200];
                    $this->emit(new Response('php://memory', $status, $headers));
                    self::assertSame($status, $GLOBALS['recorded_emission']['status']);
                }
            }
        }
    }
}
