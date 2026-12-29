<?php

declare(strict_types=1);

namespace Open9\Cpe\Tests\Support;

use Nyholm\Psr7\Response;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use RuntimeException;

final class MockHttpClient implements ClientInterface
{
    /** @var list<array{status?: int, body?: string, throw?: string}> */
    private array $queue = [];

    /** @var list<RequestInterface> */
    private array $requests = [];

    /**
     * @param array{status?: int, body?: string, throw?: string} $response
     */
    public function enqueue(array $response): void
    {
        $this->queue[] = $response;
    }

    /**
     * @return list<RequestInterface>
     */
    public function requests(): array
    {
        return $this->requests;
    }

    public function sendRequest(RequestInterface $request): ResponseInterface
    {
        $this->requests[] = $request;
        $next = array_shift($this->queue);
        if ($next === null) {
            throw new RuntimeException('No hay respuesta mock para ' . $request->getUri());
        }

        if (isset($next['throw'])) {
            throw new class ($next['throw']) extends RuntimeException implements ClientExceptionInterface {
            };
        }

        return new Response($next['status'] ?? 200, ['Content-Type' => 'application/json'], $next['body'] ?? '{}');
    }
}
