<?php

declare(strict_types=1);

namespace App\Http\Handler\Passing\Transformer;

use Psr\Http\Message\ServerRequestInterface as Request;

class HostTransformer implements Transformer
{
    public function __construct(private readonly string $host) {}

    public function transform(Request $request): Request
    {
        $uri = $request->getUri()->withHost($this->host);

        return $request->withUri($uri);
    }
}
