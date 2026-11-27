<?php
declare(strict_types=1);

namespace App\Http\Handler\Passing\Client;

use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Message\ResponseInterface as Response;

use GuzzleHttp\Client as GuzzleClient;

final class GuzzleClient implements Client
{
    private readonly GuzzleClient $client;

    public function __construct()
    {
        $this->client = new GuzzleClient();
    }

    public function send(Request $request): Response
    {
        return $this->client->send($request);
    }
}
