<?php

declare(strict_types=1);

namespace Open9\Cpe\Query;

use Open9\Cpe\Core\Exception\CpeException;
use Open9\Cpe\Core\ValueObject\DocumentId;
use Open9\Cpe\Cpe\SoapCredentials;
use Open9\Cpe\Cpe\WsSecurityHeader;
use Open9\Cpe\Gre\CdrParser;
use Open9\Cpe\Gre\CdrResult;
use SoapClient;

/** Contrato de referencia billConsultService. El integrador aporta el cliente con WSDL verificado. */
final readonly class SoapDocumentQuery
{
    public function __construct(private SoapClient $client, private CdrParser $parser)
    {
    }

    public function status(DocumentId $id, SoapCredentials $credentials): string
    {
        return $this->request($id, $credentials, false)['code'];
    }

    /** @return array{code: string, cdr: ?CdrResult, zip: ?string} */
    public function recover(DocumentId $id, SoapCredentials $credentials): array
    {
        $reply = $this->request($id, $credentials, true);
        $zip = $reply['zip'];
        return [
            'code' => $reply['code'],
            'cdr' => $zip === null ? null : $this->parser->parseZip($zip, $id),
            'zip' => $zip,
        ];
    }

    /** @return array{code: string, zip: ?string} */
    private function request(DocumentId $id, SoapCredentials $credentials, bool $cdr): array
    {
        if (!in_array($id->type()->code(), ['01', '03', '07', '08'], true)) {
            throw new CpeException('El perfil no pertenece a la consulta SOAP de CPE.');
        }
        $method = $cdr ? 'getStatusCdr' : 'getStatus';
        $key = $cdr ? 'statusCdr' : 'status';
        try {
            $this->client->__setSoapHeaders((new WsSecurityHeader())->soapHeader($credentials));
            $reply = $this->client->__soapCall($method, [[
                'rucComprobante' => $id->issuerRuc()->value(),
                'tipoComprobante' => $id->type()->code(),
                'serieComprobante' => $id->series()->value(),
                'numeroComprobante' => (int) $id->correlative()->toCanonicalString(),
            ]]);
        } catch (\Throwable) {
            throw new CpeException('Fallo de consulta SOAP de comprobante.');
        }
        $status = $reply->{$key} ?? null;
        $code = $status->statusCode ?? null;
        $zip = $status->content ?? null;
        if (!is_string($code) || trim($code) === '' || ($zip !== null && !is_string($zip))) {
            throw new CpeException('Respuesta SOAP de consulta incompleta.');
        }
        return ['code' => $code, 'zip' => $zip === '' ? null : $zip];
    }
}
