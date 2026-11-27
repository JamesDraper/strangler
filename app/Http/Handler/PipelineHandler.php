<?php

declare(strict_types=1);

namespace App\Http\Handler;

use Psr\Http\Server\RequestHandlerInterface as Handler;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\MiddlewareInterface as Middleware;
use Psr\Http\Message\ResponseInterface as Response;

use function array_values;
use function array_shift;

final class PipelineHandler implements Handler
{
    /**
     * @var list<Middleware>
     */
    private readonly array $middlewares;

    private readonly Handler $handler;

    public function __construct(Handler $handler, Middleware ...$middlewares)
    {
        $this->middlewares = array_values($middlewares);
        $this->handler = $handler;
    }

    public function handle(Request $request): Response
    {
        if ([] === $this->middlewares) {
            return $this->handler->handle($request);
        }

        $middlewares = $this->middlewares;
        $currentMiddleware = array_shift($middlewares);

        $nextHandler = new self($this->handler, ...$middlewares);

        return $currentMiddleware->process($request, $nextHandler);
    }
}
