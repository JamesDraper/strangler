<?php

declare(strict_types=1);

namespace App\Http\Handler\Passing;

use App\Http\Handler\Passing\Transformer\Transformer;
use App\Http\Handler\Passing\Client\Client;

use Psr\Http\Server\RequestHandlerInterface as Handler;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\MiddlewareInterface as Middleware;
use Psr\Http\Message\ResponseInterface as Response;

final class PassingHandler implements Handler
{
    public function __construct(
        private readonly Transformer $transformer,
        private readonly Client $client,
    ) {}

    public function handle(Request $request): Response
    {
        $request = $this->transformer->transform($request);

        return $this->client->send($request);
    }
}
