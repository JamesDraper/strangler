<?php
declare(strict_types=1);

namespace Tests\Http\Handler;

use App\Http\Handler\PipelineHandler;

use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\RequestHandlerInterface as Handler;
use Psr\Http\Server\MiddlewareInterface as Middleware;
use Psr\Http\Message\ResponseInterface as Response;

use PHPUnit\Framework\Attributes\Test;

use Mockery\Adapter\Phpunit\MockeryTestCase;
use Mockery\MockInterface;
use Mockery;

use function sprintf;

final class PipelineHandlerTest extends MockeryTestCase
{
    #[Test]
    public function it_delegates_to_the_handler_when_there_is_no_middleware(): void
    {
        $request = Mockery::mock(Request::class);
        $response = Mockery::mock(Response::class);

        $handler = Mockery::mock(Handler::class);

        $pipeline = new PipelineHandler($handler);

        $handler
            ->expects()
            ->handle($request)
            ->andReturn($response);

        $this->assertSame($response, $pipeline->handle($request));
    }

    #[Test]
    public function it_passes_the_request_to_the_first_middleware(): void
    {
        $request = Mockery::mock(Request::class);
        $response = Mockery::mock(Response::class);

        $handler = Mockery::mock(Handler::class);
        $middleware = Mockery::mock(Middleware::class);

        $pipeline = new PipelineHandler($handler, $middleware);

        $middleware
            ->expects()
            ->process($request, Mockery::type(Handler::class))
            ->andReturn($response);

        $this->assertSame($response, $pipeline->handle($request));
    }

    #[Test]
    public function middleware_can_short_circuit_the_pipeline(): void
    {
        $request = Mockery::mock(Request::class);
        $response = Mockery::mock(Response::class);

        $handler = Mockery::mock(Handler::class);
        $middleware1 = Mockery::mock(Middleware::class);
        $middleware2 = Mockery::mock(Middleware::class);

        $pipeline = new PipelineHandler($handler, $middleware1, $middleware2);

        $middleware1
            ->expects()
            ->process($request, Mockery::type(Handler::class))
            ->andReturn($response);

        $this->assertSame($response, $pipeline->handle($request));
    }

    #[Test]
    public function it_runs_middleware_in_order_before_the_handler(): void
    {
        $request = Mockery::mock(Request::class);
        $response = Mockery::mock(Response::class);

        $log = [];

        $handler = $this->mockLoggingHandler($log, $response);
        $middleware1 = $this->mockLoggingMiddleware($log, 'middleware-1');
        $middleware2 = $this->mockLoggingMiddleware($log, 'middleware-2');
        $middleware3 = $this->mockLoggingMiddleware($log, 'middleware-3');

        $pipeline = new PipelineHandler($handler, $middleware1, $middleware2, $middleware3);

        $this->assertSame($response, $pipeline->handle($request));
        $this->assertSame([
            'middleware-1:in',
            'middleware-2:in',
            'middleware-3:in',
            'handler',
            'middleware-3:out',
            'middleware-2:out',
            'middleware-1:out',
        ], $log);
    }

    #[Test]
    public function middleware_can_replace_the_response(): void
    {
        $request = Mockery::mock(Request::class);
        $response1 = Mockery::mock(Response::class);
        $response2 = Mockery::mock(Response::class);

        $handler = Mockery::mock(Handler::class);
        $middleware = Mockery::mock(Middleware::class);

        $pipeline = new PipelineHandler($handler, $middleware);

        $handler
            ->expects()
            ->handle($request)
            ->andReturn($response1);

        $middleware
            ->expects()
            ->process($request, Mockery::type(Handler::class))
            ->andReturnUsing(static function (Request $request, Handler $next) use ($response2): Response {
                $next->handle($request);

                return $response2;
            });

        $this->assertSame($response2, $pipeline->handle($request));
    }

    #[Test]
    public function it_does_not_pass_itself_to_middleware(): void
    {
        $request = Mockery::mock(Request::class);

        $handler = Mockery::mock(Handler::class);
        $middleware = Mockery::mock(Middleware::class);

        $pipeline = new PipelineHandler($handler, $middleware);

        $handler
            ->expects()
            ->handle($request)
            ->andReturn(Mockery::mock(Response::class));

        $middleware
            ->expects()
            ->process($request, Mockery::on(
                static fn (mixed $next): bool => $next instanceof Handler && $next !== $pipeline,
            ))
            ->andReturnUsing(
                static fn (Request $request, Handler $next): Response => $next->handle($request),
            );

        $pipeline->handle($request);
    }

    /**
     * @param list<string> $log
     */
    private function mockLoggingMiddleware(array &$log, string $name): Middleware&MockInterface
    {
        $middleware = Mockery::mock(Middleware::class);

        $middleware
            ->allows()
            ->process(Mockery::type(Request::class), Mockery::type(Handler::class))
            ->andReturnUsing(static function (Request $request, Handler $next) use (&$log, $name): Response {
                $log[] = sprintf('%s:in', $name);
                $response = $next->handle($request);
                $log[] = sprintf('%s:out', $name);

                return $response;
            });

        return $middleware;
    }

    /**
     * @param list<string> $log
     */
    private function mockLoggingHandler(array &$log, Response $response): Handler&MockInterface
    {
        $handler = Mockery::mock(Handler::class);
        $handler
            ->allows()
            ->handle(Mockery::type(Request::class))
            ->andReturnUsing(static function () use (&$log, $response): Response {
                $log[] = 'handler';

                return $response;
            });

        return $handler;
    }
}
