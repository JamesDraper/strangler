<?php
declare(strict_types=1);

namespace Tests\Http\Handler\Passing\Transformer;

use App\Http\Handler\Passing\Transformer\HostTransformer;

use Laminas\Diactoros\ServerRequest;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class HostTransformerTest extends TestCase
{
    #[Test]
    public function it_replaces_the_uri_host(): void
    {
        $request = $this->createRequest('https://application.com/orders');

        $transformed = (new HostTransformer('legacy.com'))->transform($request);

        $this->assertSame('https://legacy.com/orders', (string) $transformed->getUri());
    }

    #[Test]
    public function it_keeps_a_non_standard_port(): void
    {
        $request = $this->createRequest('http://application.com:8080/orders');

        $transformed = (new HostTransformer('legacy.com'))->transform($request);

        $this->assertSame('http://legacy.com:8080/orders', (string) $transformed->getUri());
    }

    #[Test]
    public function it_preserves_the_rest_of_the_uri(): void
    {
        $request = $this->createRequest('https://user:secret@application.com:8443/orders/42?expand=items#summary');

        $transformed = (new HostTransformer('legacy.com'))->transform($request);

        $this->assertSame(
            'https://user:secret@legacy.com:8443/orders/42?expand=items#summary',
            (string) $transformed->getUri(),
        );
    }

    #[Test]
    public function it_preserves_the_method_body_and_other_headers(): void
    {
        $request = $this->createRequest('https://application.com/orders', ['X-Request-Id' => 'abc-123'], 'POST');
        $request->getBody()->write('{"id":42}');

        $transformed = (new HostTransformer('legacy.com'))->transform($request);

        $this->assertSame('https://legacy.com/orders', (string) $transformed->getUri());
        $this->assertSame('POST', $transformed->getMethod());
        $this->assertSame('abc-123', $transformed->getHeaderLine('X-Request-Id'));
        $this->assertSame('{"id":42}', (string) $transformed->getBody());
    }

    /**
     * @param array<non-empty-string, string> $headers
     */
    private function createRequest(string $uri, array $headers = [], string $method = 'GET'): ServerRequest
    {
        return new ServerRequest(uri: $uri, method: $method, body: 'php://memory', headers: $headers);
    }
}
