<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

$request = Laminas\Diactoros\ServerRequestFactory::fromGlobals();

$passingHandler = new App\Http\Handler\Passing\PassingHandler(
    new App\Http\Handler\Passing\Transformer\HostTransformer(),
    new App\Http\Handler\Passing\Client\GuzzleClient(),
);

$middlewares = [
    //
];

$pipelineHandler = new App\Http\Handler\PipelineHandler($passingHandler, ...$middlewares);

$runner = new App\Http\Runner($pipelineHandler);
$runner->run($request);
