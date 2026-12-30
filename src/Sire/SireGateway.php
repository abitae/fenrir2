<?php

declare(strict_types=1);

namespace Open9\Cpe\Sire;

use Open9\Cpe\Core\Exception\CpeException;
use Open9\Cpe\Transport\OAuth\AccessToken;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\RequestFactoryInterface;

final class SireGateway
{
    public function __construct(
        private ClientInterface $http,
        private RequestFactoryInterface $requests,
        private string $baseUrl = 'https://api-sire.sunat.gob.pe',
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function listPeriods(AccessToken $token, string $bookCode): array
    {
        $this->book($bookCode);
        $url = $this->baseUrl . '/v1/contribuyente/migeigv/libros/rvierce/padron/web/omisos/'
            . rawurlencode($bookCode) . '/periodos';

        return $this->getJson($url, $token);
    }

    public function proposal(
        AccessToken $token,
        BookCode $book,
        string $period,
        int $format = 0,
        ?string $series = null,
        ?string $number = null,
    ): string {
        $this->period($period);
        if (!in_array($format, [0, 1], true)) {
            throw new CpeException('Formato SIRE inválido.');
        }
        $params = ['codTipoArchivo' => $format];
        if ($book === BookCode::Rce) {
            if (trim($series ?? '') === '' || trim($number ?? '') === '') {
                throw new CpeException('SUN-17 pide serie y número. Falta confirmar la exportación RCE sin filtro.');
            }
            $params += ['codOrigenEnvio' => 2, 'numSerieCDP' => $series, 'numCDP' => $number];
            $path = 'rce/propuesta/web/propuesta/' . $period . '/exportacioncomprobantepropuesta';
        } else {
            if ($series !== null || $number !== null) {
                throw new CpeException('El filtro de serie y número corresponde a RCE.');
            }
            $path = 'rvie/propuesta/web/propuesta/' . $period . '/exportapropuesta';
        }
        $url = $this->baseUrl . '/v1/contribuyente/migeigv/libros/' . $path . '?' . http_build_query($params);
        return $this->ticket($this->getJson($url, $token));
    }

    public function acceptProposal(
        AccessToken $token,
        string $period,
        MutationConsent $consent,
        BookCode $book = BookCode::Rvie,
    ): string {
        if (!$consent->approved()) {
            throw new CpeException('Aceptar propuesta SIRE requiere consentimiento explícito.');
        }

        $this->period($period);
        $path = $book === BookCode::Rvie
            ? 'rvie/propuesta/web/propuesta/' . $period . '/aceptapropuesta'
            : 'rce/propuesta/web/registroslibros/' . $period . '/aceptarpropuesta';
        return $this->ticket(json_decode($this->post($path, $token), true));
    }

    /** Un preliminar sin ticket en RVIE termina este paso, sin confirmar la generación del libro. */
    public function registerPreliminary(
        AccessToken $token,
        BookCode $book,
        string $period,
        MutationConsent $consent,
    ): ?string {
        if (!$consent->approved()) {
            throw new CpeException('Registrar el preliminar SIRE requiere consentimiento explícito.');
        }
        $this->period($period);
        $path = $book === BookCode::Rvie
            ? 'rvierce/gestionlibro/web/registroslibros/' . $period . '/registrapreliminar'
            : 'rce/preliminar/web/registroslibros/' . $period . '/registrapreliminares';
        $body = $this->post($path, $token);
        if ($book === BookCode::Rvie && trim($body) === '') {
            return null;
        }
        return $this->ticket(json_decode($body, true));
    }

    private function post(string $path, AccessToken $token): string
    {
        $url = $this->baseUrl . '/v1/contribuyente/migeigv/libros/' . $path;
        $request = $this->requests->createRequest('POST', $url)
            ->withHeader('Authorization', 'Bearer ' . $token->value())
            ->withHeader('Accept', 'application/json')
            ->withHeader('Content-Type', 'application/json');
        $response = $this->send($request);
        return (string) $response->getBody();
    }

    /**
     * @return array<string, mixed>
     */
    public function queryTicket(
        AccessToken $token,
        string $periodStart,
        string $periodEnd,
        string $ticket,
        string $bookCode,
        int $page = 1,
        int $perPage = 20,
    ): array {
        $this->book($bookCode);
        $this->period($periodStart);
        $this->period($periodEnd);
        if ($periodStart > $periodEnd || $page < 1 || $perPage < 1 || trim($ticket) === '') {
            throw new CpeException('Consulta de ticket SIRE inválida.');
        }
        $url = $this->baseUrl
            . '/v1/contribuyente/migeigv/libros/rvierce/gestionprocesosmasivos/web/masivo/consultaestadotickets'
            . '?perIni=' . rawurlencode($periodStart)
            . '&perFin=' . rawurlencode($periodEnd)
            . '&page=' . $page . '&perPage=' . $perPage
            . '&numTicket=' . rawurlencode($ticket)
            . '&codLibro=' . rawurlencode($bookCode)
            . '&codOrigenEnvio=2';

        $data = $this->getJson($url, $token);
        $rows = $data['registros'] ?? null;
        if (!is_array($rows)) {
            throw new CpeException('Faltan registros de tickets SIRE.');
        }
        foreach ($rows as $row) {
            if (
                !is_array($row) || ($row['numTicket'] ?? null) !== $ticket
                || ($row['codLibro'] ?? $bookCode) !== $bookCode
                || ($row['perTributario'] ?? '') < $periodStart || ($row['perTributario'] ?? '') > $periodEnd
            ) {
                throw new CpeException('Ticket SIRE de otro período, libro u operación.');
            }
        }
        return $data;
    }

    /**
     * Cada parte es un archivo identificado por la respuesta del ticket. El ERP confirma cada índice guardado.
     * @param list<array{nomArchivoReporte: string, codTipoArchivoReporte: ?string}> $files
     * @return \Generator<int, string>
     */
    public function downloadParts(
        AccessToken $token,
        BookCode $book,
        string $period,
        string $ticket,
        string $process,
        array $files,
        int $start = 0,
    ): \Generator {
        if ($start < 0 || $start > count($files)) {
            throw new CpeException('Índice de reanudación inválido.');
        }
        for ($index = $start; $index < count($files); ++$index) {
            $file = $files[$index];
            yield $index => $this->downloadReport(
                $token,
                $book,
                $period,
                $ticket,
                $process,
                $file['nomArchivoReporte'],
                $file['codTipoArchivoReporte'],
            );
        }
    }

    public function downloadReport(
        AccessToken $token,
        BookCode $book,
        string $period,
        string $ticket,
        string $process,
        string $filename,
        ?string $fileType,
    ): string {
        $this->period($period);
        if (trim($ticket) === '' || trim($process) === '' || $filename === '' || basename($filename) !== $filename) {
            throw new CpeException('Referencia de archivo SIRE inválida.');
        }
        $url = $this->baseUrl . '/v1/contribuyente/migeigv/libros/rvierce/gestionprocesosmasivos/web/masivo/'
            . 'archivoreporte?' . http_build_query([
                'nomArchivoReporte' => $filename,
                'codTipoArchivoReporte' => $fileType ?? 'null',
                'perTributario' => $period,
                'codProceso' => $process,
                'numTicket' => $ticket,
                'codLibro' => $book->value,
            ], '', '&', PHP_QUERY_RFC3986);
        $request = $this->requests->createRequest('GET', $url)
            ->withHeader('Authorization', 'Bearer ' . $token->value())
            ->withHeader('Accept', 'application/json')
            ->withHeader('Content-Type', 'application/json');
        $response = $this->send($request);
        $bytes = (string) $response->getBody();
        if ($bytes === '' || is_array(json_decode($bytes, true))) {
            throw new CpeException('Se esperaba un archivo de reporte SIRE.');
        }
        return $bytes;
    }

    private function send(RequestInterface $request): ResponseInterface
    {
        try {
            $response = $this->http->sendRequest($request);
        } catch (ClientExceptionInterface) {
            throw new CpeException('Fallo de transporte SIRE. Conciliar antes de repetir una mutación.');
        }
        if ($response->getStatusCode() !== 200) {
            throw new CpeException('SIRE respondió HTTP ' . $response->getStatusCode() . '.');
        }
        return $response;
    }

    private function book(string $code): void
    {
        if (BookCode::tryFrom($code) === null) {
            throw new CpeException('Libro SIRE desconocido.');
        }
    }

    private function period(string $period): void
    {
        if (!preg_match('/^[0-9]{4}(0[1-9]|1[0-2])$/D', $period)) {
            throw new CpeException('Período SIRE inválido.');
        }
    }

    private function ticket(mixed $data): string
    {
        if (!is_string($data['numTicket'] ?? null) || trim($data['numTicket']) === '') {
            throw new CpeException('SIRE no devolvió ticket válido.');
        }
        return $data['numTicket'];
    }

    /** @return array<string, mixed> */
    private function getJson(string $url, AccessToken $token): array
    {
        $request = $this->requests->createRequest('GET', $url)
            ->withHeader('Authorization', 'Bearer ' . $token->value())
            ->withHeader('Accept', 'application/json')
            ->withHeader('Content-Type', 'application/json');
        $response = $this->send($request);
        $decoded = json_decode((string) $response->getBody(), true);
        if (!is_array($decoded)) {
            throw new CpeException('SIRE devolvió un cuerpo no JSON.');
        }

        return $decoded;
    }
}
