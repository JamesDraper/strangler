# Strangler

A bare-bones PHP skeleton for strangling legacy applictions.

The app sits between clients and an existing (legacy) site. Every incoming request goes through an optional stack of PSR-15 middleware and is then forwarded to the legacy site. The legacy site's response is sent back to the client unchanged.

On day one it is a transparent proxy. Over time you can:

- Add middleware in front of the legacy site for things like security headers, authentication, rate limiting or logging, without touching the legacy code.
- Add routing middleware that catches selected legacy routes and serves them from new code in this app, or forwards them to a different app entirely.

Eventually, when the legacy app has nothing left to serve and can be removed.

```mermaid
flowchart TB
    CLIENT["Client"]

    subgraph STRANGLER["Strangler App"]
        direction TB

        PIPELINE_HANDLER["Pipeline Handler"]
        MIDDLEWARE_1["Middleware 1"]
        MIDDLEWARE_2["Middleware 2"]
        PASSING_HANDLER["Passing Handler"]
    end
    
    LEGACY_SITE["Legacy Site"]

    CLIENT --> PIPELINE_HANDLER
    PIPELINE_HANDLER --> CLIENT
    PIPELINE_HANDLER --> MIDDLEWARE_1
    MIDDLEWARE_1 --> PIPELINE_HANDLER
    MIDDLEWARE_1 --> MIDDLEWARE_2
    MIDDLEWARE_2 --> MIDDLEWARE_1
    MIDDLEWARE_2 --> PASSING_HANDLER
    PASSING_HANDLER --> MIDDLEWARE_2
    PASSING_HANDLER --> LEGACY_SITE
    LEGACY_SITE --> PASSING_HANDLER
```

## How it works

Everything is built on PSR-7 (HTTP messages) and PSR-15 (handlers and middleware), so any PSR-15 middleware can be dropped in.

| Component | Location | Responsibility |
| --- | --- | --- |
| `Runner` | `app/Http/Runner.php` | Builds the server request from PHP globals, passes it to a handler, and emits the response with Laminas' `SapiStreamEmitter`. |
| `PipelineHandler` | `app/Http/Handler/PipelineHandler.php` | Runs the request through a list of PSR-15 middleware in order, then hands it to the final handler. Any middleware can short-circuit and returns its own response. |
| `PassingHandler` | `app/Http/Handler/Passing/PassingHandler.php` | The final handler. Rewrites the request with a `Transformer`, then sends it to the legacy site with a `Client`. |
| `Transformer` | `app/Http/Handler/Passing/Transformer/` | Changes the request before it is forwarded. `HostTransformer` swaps the URI host for the legacy site's host. |
| `Client` | `app/Http/Handler/Passing/Client/` | Sends the forwarded request and returns the response. `GuzzleClient` is the default implementation. |
| Middleware | `app/Http/Middleware/` | Your PSR-15 middleware (empty to start). |

`public/index.php` is the front controller that wires these together.

## Requirements

- PHP 8.5.1 or later
- Composer

## Adding middleware

Write a class that implements `Psr\Http\Server\MiddlewareInterface` in `app/Http/Middleware/`, then add it to the `$middlewares` array in `public/index.php`. Middleware runs in the order listed.

For example, a middleware that adds a security header to every response from the legacy site:

```php
<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Psr\Http\Server\RequestHandlerInterface as Handler;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\MiddlewareInterface as Middleware;
use Psr\Http\Message\ResponseInterface as Response;

final class ContentTypeOptionsMiddleware implements Middleware
{
    public function process(Request $request, Handler $handler): Response
    {
        return $handler->handle($request)
            ->withHeader('X-Content-Type-Options', 'nosniff');
    }
}
```

```php
$middlewares = [
    new App\Http\Middleware\ContentTypeOptionsMiddleware(),
];
```

## Replacing legacy routes

To strangle a route, add middleware that matches it and returns a response itself rather than calling `$handler->handle()`. Matching requests never reach the legacy site; everything else is passed through as before.

```php
public function process(Request $request, Handler $handler): Response
{
    if ('GET' === $request->getMethod() && '/about' === $request->getUri()->getPath()) {
        return $this->newAboutPageHandler->handle($request);
    }

    return $handler->handle($request);
}
```

The replacement handler can render the route in this app, or be another `PassingHandler` with its own `Transformer` that forwards the request to a different app.
