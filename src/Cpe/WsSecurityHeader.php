<?php

declare(strict_types=1);

namespace Open9\Cpe\Cpe;

/**
 * UsernameToken WS-Security. No registra usuario ni clave.
 */
final class WsSecurityHeader
{
    public function usernameToken(SoapCredentials $credentials): string
    {
        $user = htmlspecialchars($credentials->username(), ENT_XML1);
        $password = htmlspecialchars($credentials->password(), ENT_XML1);

        return '<wsse:Security xmlns:wsse='
            . '"http://docs.oasis-open.org/wss/2004/01/oasis-200401-wss-wssecurity-secext-1.0.xsd">'
            . '<wsse:UsernameToken>'
            . '<wsse:Username>' . $user . '</wsse:Username>'
            . '<wsse:Password>' . $password . '</wsse:Password>'
            . '</wsse:UsernameToken>'
            . '</wsse:Security>';
    }
}
