<?php
declare(strict_types=1);

namespace App\Http;

use Psr\Http\Server\RequestHandlerInterface as Handler;

use Laminas\Diactoros\ServerRequestFactory\ServerRequestFactory;
use Laminas\HttpHandlerRunner\Emitter\SapiStreamEmitter;

/**
 * @internal
 */
class Runner
{
    public function run(Handler $handler)
    {
        $request = ServerRequestFactory::fromGlobals();

        $response = $handler->handle($request);

        $emitter = new SapiStreamEmitter();
        $emitter->emit($response);
    }
}
