<?php

declare(strict_types=1);

namespace App\Http\Handler\Passing\Transformer;

use Psr\Http\Message\ServerRequestInterface as Request;

interface Transformer
{
    public function transform(Request $request): Request;
}
