<?php

/**
 * This file is part of coisa/http.
 *
 * (c) Felipe Sayão Lobato Abreu <github@felipeabreu.com.br>
 *
 * This source file is subject to the license that is bundled
 * with this source code in the file LICENSE.
 */

declare(strict_types=1);

namespace CoiSA\Http\Test;

use CoiSA\Http\Client\RequestHandlerClient;
use PHPUnit\Framework\TestCase;
use Prophecy\Argument;
use Prophecy\Prophecy\ObjectProphecy;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestFactoryInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\StreamInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Class RequestHandlerClientTest
 *
 * @package CoiSA\Http\Test
 */
final class RequestHandlerClientTest extends TestCase
{
    /** @var ObjectProphecy|RequestHandlerInterface */
    private $requestHandler;

    /** @var ObjectProphecy|ServerRequestFactoryInterface */
    private $serverRequestFactory;

    /** @var ObjectProphecy|RequestInterface */
    private $request;

    /** @var ObjectProphecy|ServerRequestInterface */
    private $serverRequest;

    /** @var ObjectProphecy|ResponseInterface */
    private $response;

    public function setUp(): void
    {
        $this->requestHandler       = $this->prophesize(RequestHandlerInterface::class);
        $this->serverRequestFactory = $this->prophesize(ServerRequestFactoryInterface::class);
        $this->request              = $this->prophesize(RequestInterface::class);
        $this->serverRequest        = $this->prophesize(ServerRequestInterface::class);
        $this->response             = $this->prophesize(ResponseInterface::class);

        $method = 'GET';
        $uri    = 'http://google.com';

        $this->request->getMethod()->willReturn($method);
        $this->request->getUri()->willReturn($uri);
        $this->request->getHeaders()->willReturn([]);
        $body = $this->prophesize(StreamInterface::class)->reveal();
        $this->request->getBody()->willReturn($body);
        $this->request->getProtocolVersion()->willReturn('1.1');
        $this->request->getRequestTarget()->willReturn('/');
        $this->serverRequest->withBody($body)->will([$this->serverRequest, 'reveal']);
        $this->serverRequest->withProtocolVersion('1.1')->will([$this->serverRequest, 'reveal']);
        $this->serverRequest->withRequestTarget('/')->will([$this->serverRequest, 'reveal']);

        $this->serverRequestFactory
            ->createServerRequest($method, $uri, $_SERVER)
            ->will([$this->serverRequest, 'reveal']);

        $this->requestHandler->handle($this->request->reveal())->will([$this->response, 'reveal']);
        $this->requestHandler->handle($this->serverRequest->reveal())->will([$this->response, 'reveal']);
    }

    public function testImplementClientInterface(): void
    {
        $client = new RequestHandlerClient($this->requestHandler->reveal());
        $this->assertInstanceOf(ClientInterface::class, $client);
    }

    public function testConstructorWithoutServerRequestFactory(): void
    {
        $client = new RequestHandlerClient($this->requestHandler->reveal());
        $this->assertInstanceOf(RequestHandlerClient::class, $client);
    }

    public function testConstructorWithServerRequestFactory(): void
    {
        $client = new RequestHandlerClient($this->requestHandler->reveal(), $this->serverRequestFactory->reveal());
        $this->assertInstanceOf(RequestHandlerClient::class, $client);
    }

    public function testSendServerRequestReturnResponse(): void
    {
        $this->requestHandler->handle(Argument::type(ServerRequestInterface::class))->shouldBeCalledOnce();

        $client   = new RequestHandlerClient($this->requestHandler->reveal());
        $response = $client->sendRequest($this->serverRequest->reveal());

        $this->assertInstanceOf(ResponseInterface::class, $response);
    }

    public function testSendRequestReturnResponse(): void
    {
        $this->serverRequestFactory->createServerRequest(
            Argument::type('string'),
            Argument::type('string'),
            Argument::type('array')
        )->shouldBeCalledOnce();

        $this->requestHandler->handle(Argument::type(RequestInterface::class))->shouldBeCalledOnce();

        $client   = new RequestHandlerClient($this->requestHandler->reveal(), $this->serverRequestFactory->reveal());
        $response = $client->sendRequest($this->request->reveal());

        $this->assertInstanceOf(ResponseInterface::class, $response);
    }
}
