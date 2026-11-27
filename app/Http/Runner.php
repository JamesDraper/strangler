<?php
declare(strict_types=1);

namespace App\Http;

use Psr\Http\Server\RequestHandlerInterface as Handler;

use Laminas\HttpHandlerRunner\Emitter\SapiStreamEmitter;
use Laminas\Diactoros\ServerRequestFactory;

/**
 * @internal
 */
class Runner
{
    public function run(Handler $handler): void
    {
        $request = ServerRequestFactory::fromGlobals();

        $response = $handler->handle($request);

        $emitter = new SapiStreamEmitter();
        $emitter->emit($response);
    }
}
