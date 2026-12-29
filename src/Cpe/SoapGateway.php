<?php

declare(strict_types=1);

namespace Open9\Cpe\Cpe;

use Open9\Cpe\Archive\DocumentArchive;

interface SoapGateway
{
    /**
     * @return array{cdrZip: string}
     */
    public function sendBill(DocumentArchive $archive, SoapCredentials $credentials): array;

    public function sendSummary(DocumentArchive $archive, SoapCredentials $credentials): string;

    /**
     * @return array{statusCode: string, cdrZip: ?string}
     */
    public function getStatus(string $ticket, SoapCredentials $credentials): array;
}
