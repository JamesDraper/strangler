<?php

declare(strict_types=1);

namespace App\Http\Handler\Passing\Client;

use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Message\ResponseInterface as Response;

interface Client
{
    public function send(Request $request): Response;
}
