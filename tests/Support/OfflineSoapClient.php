<?php

declare(strict_types=1);

namespace Open9\Cpe\Tests\Support;

final class OfflineSoapClient extends \SoapClient
{
    public string $request = '';
    public string $response = '';

    public function __construct(?string $wsdl = null)
    {
        parent::__construct($wsdl ?? __DIR__ . '/billing-lab.wsdl', ['cache_wsdl' => WSDL_CACHE_NONE]);
    }

    public function __doRequest(
        string $request,
        string $location,
        string $action,
        int $version,
        bool $oneWay = false,
        ?string $uriParserClass = null,
    ): string {
        $this->request = $request;
        return '<s:Envelope xmlns:s="http://schemas.xmlsoap.org/soap/envelope/"'
            . ' xmlns:g="http://service.sunat.gob.pe"><s:Body>' . $this->response . '</s:Body></s:Envelope>';
    }
}
