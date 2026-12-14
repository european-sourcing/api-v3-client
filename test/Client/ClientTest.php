<?php

namespace EuropeanSourcing\Apiv3Client\Tests\Client;

use EuropeanSourcing\Apiv3Client\Client;
use EuropeanSourcing\Apiv3Client\Common\Collection;
use EuropeanSourcing\Apiv3Client\QueryBuilder;
use EuropeanSourcing\Apiv3Client\QueryHandler;
use EuropeanSourcing\Apiv3Client\Response\ImageTokenizeResponse;
use EuropeanSourcing\Apiv3Client\SearchHandler;
use Exception;
use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Exception\ClientException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;

class ClientTest extends TestCase
{
    /** @var array<int, array{request: RequestInterface}> */
    private array $history = [];

    public function testSearchLightSendsJsonBodyWithContentType(): void
    {
        $client = $this->createClient(['products' => [], 'pagination' => ['total_items' => 0]]);

        $client->searchLight(new QueryHandler('fr'));

        $request = $this->history[0]['request'];
        $this->assertSame('POST', $request->getMethod());
        $this->assertSame('https://api.test/search/light', (string) $request->getUri());
        $this->assertSame('application/json', $request->getHeaderLine('Content-Type'));
        $this->assertSame('token', $request->getHeaderLine('X-AUTH-TOKEN'));
        $this->assertSame((new QueryHandler('fr'))->export(), json_decode((string) $request->getBody(), true));
    }

    public function testSearchSendsJsonBodyWithContentType(): void
    {
        $client = $this->createClient(['products' => [], 'pagination' => ['total_items' => 0]]);

        $client->search(new QueryHandler('fr'));

        $request = $this->history[0]['request'];
        $this->assertSame('https://api.test/search', (string) $request->getUri());
        $this->assertSame('application/json', $request->getHeaderLine('Content-Type'));
    }

    public function testContentTypeIsNotDuplicatedWhenInjectedGuzzleClientAlreadySetsIt(): void
    {
        $client = $this->createClient(
            ['products' => [], 'pagination' => ['total_items' => 0]],
            ['headers' => ['Content-Type' => 'application/json']]
        );

        $client->searchLight(new QueryHandler('fr'));

        $this->assertSame(
            ['application/json'],
            $this->history[0]['request']->getHeader('Content-Type')
        );
    }

    public function testImageTokenizeSendsTheImageAsMultipart(): void
    {
        $client = $this->createClient([
            'image_query' => 'vector',
            'encoder' => 'siglip2',
            'timings_ms' => ['encodage' => 312.4, 'total' => 312.4],
        ]);

        $response = $client->imageTokenize('jpeg-bytes', 'photo.jpg');

        $request = $this->history[0]['request'];
        $this->assertSame('POST', $request->getMethod());
        $this->assertSame('https://api.test/image/tokenize', (string) $request->getUri());
        $this->assertSame('token', $request->getHeaderLine('X-AUTH-TOKEN'));
        $this->assertStringStartsWith('multipart/form-data; boundary=', $request->getHeaderLine('Content-Type'));
        $body = (string) $request->getBody();
        $this->assertStringContainsString('name="image"; filename="photo.jpg"', $body);
        $this->assertStringContainsString('Content-Type: image/jpeg', $body);
        $this->assertStringContainsString('jpeg-bytes', $body);

        $this->assertInstanceOf(ImageTokenizeResponse::class, $response);
        $this->assertSame('vector', $response->getImageQuery());
        $this->assertSame('siglip2', $response->getEncoder());
        $this->assertSame(['encodage' => 312.4, 'total' => 312.4], $response->getTimings());
    }

    public function testImageTokenizeAcceptsAResponseWithOnlyTheImageQuery(): void
    {
        $response = $this->createClient(['image_query' => 'vector'])->imageTokenize('jpeg-bytes', 'photo.jpg');

        $this->assertSame('vector', $response->getImageQuery());
        $this->assertNull($response->getEncoder());
        $this->assertSame([], $response->getTimings());
    }

    public function testImageTokenizeIgnoresInvalidTimings(): void
    {
        $response = $this->createClient(['image_query' => 'vector', 'timings_ms' => 312.4])
            ->imageTokenize('jpeg-bytes', 'photo.jpg');

        $this->assertSame([], $response->getTimings());
    }

    public function testImageTokenizeFailsWithoutImageQuery(): void
    {
        $client = $this->createClient(['encoder' => 'siglip2']);

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('no image_query');

        $client->imageTokenize('jpeg-bytes', 'photo.jpg');
    }

    public function testImageTokenizeErrorKeepsTheHttpStatus(): void
    {
        $client = $this->createClient(['message' => 'Image too large', 'status' => 413], [], 413);

        try {
            $client->imageTokenize('jpeg-bytes', 'photo.jpg');
            $this->fail('A ClientException was expected.');
        } catch (ClientException $e) {
            $this->assertSame(413, $e->getResponse()->getStatusCode());
        }
    }

    public function testSearchSendsTheImageQuery(): void
    {
        $client = $this->createClient(['products' => [], 'pagination' => ['total_items' => 0]]);
        $searchHandler = new SearchHandler();
        $searchHandler->add((new QueryBuilder())->imageQuery('vector'));
        $queryHandler = new QueryHandler('fr');
        $queryHandler->addSearchHandler($searchHandler);

        $client->search($queryHandler);

        $body = json_decode((string) $this->history[0]['request']->getBody(), true);
        $this->assertSame([['image_query' => 'vector']], $body['search_handlers']);
    }

    public function testBrands(): void
    {
        $client = $this->createClient([
            ['id' => 1292, 'name' => 'Valenta', 'slug' => 'valenta'],
        ]);

        $brands = $client->brands();

        $this->assertInstanceOf(Collection::class, $brands);
        $this->assertCount(1, $brands);
        $this->assertSame('Valenta', $brands->get('1292')->getName());
    }

    /**
     * @param array<mixed> $responseBody
     * @param array<string, mixed> $guzzleConfig
     */
    private function createClient(array $responseBody, array $guzzleConfig = [], int $status = 200): Client
    {
        $this->history = [];
        $stack = HandlerStack::create(new MockHandler([
            new Response($status, ['Content-Type' => 'application/json'], json_encode($responseBody)),
        ]));
        $stack->push(Middleware::history($this->history));

        return new Client(
            new GuzzleClient(['handler' => $stack] + $guzzleConfig),
            'https://api.test',
            'token'
        );
    }
}
