<?php

declare(strict_types=1);

namespace App\Http\Handler\Passing\Client;

use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Message\ResponseInterface as Response;

final class GuzzleClient implements Client
{
    private readonly \GuzzleHttp\Client $client;

    public function __construct()
    {
        $this->client = new \GuzzleHttp\Client();
    }

    public function send(Request $request): Response
    {
        return $this->client->send($request);
    }
}
