<?php

declare(strict_types=1);

namespace Tests\Http\Handler\Passing;

use App\Http\Handler\Passing\Transformer\Transformer;
use App\Http\Handler\Passing\Client\Client;
use App\Http\Handler\Passing\PassingHandler;

use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Message\ResponseInterface as Response;

use PHPUnit\Framework\Attributes\Test;

use Mockery\Adapter\Phpunit\MockeryTestCase;
use Mockery;

use RuntimeException;

final class PassingHandlerTest extends MockeryTestCase
{
    #[Test]
    public function it_sends_the_transformed_request_and_returns_the_response(): void
    {
        $request1 = Mockery::mock(Request::class);
        $request2 = Mockery::mock(Request::class);
        $response = Mockery::mock(Response::class);

        $transformer = Mockery::mock(Transformer::class);
        $client = Mockery::mock(Client::class);

        $handler = new PassingHandler($transformer, $client);

        $transformer
            ->expects()
            ->transform($request1)
            ->andReturn($request2);

        $client
            ->expects()
            ->send($request2)
            ->andReturn($response);

        $this->assertSame($response, $handler->handle($request1));
    }
}
