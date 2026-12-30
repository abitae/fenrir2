<?php

declare(strict_types=1);

namespace Open9\Cpe\Cpe;

/** UsernameToken WS-Security. No registra usuario ni clave. */
final class WsSecurityHeader
{
    private const NAMESPACE = 'http://docs.oasis-open.org/wss/2004/01/'
        . 'oasis-200401-wss-wssecurity-secext-1.0.xsd';
    private const PASSWORD_TYPE = 'http://docs.oasis-open.org/wss/2004/01/'
        . 'oasis-200401-wss-username-token-profile-1.0#PasswordText';

    public function usernameToken(SoapCredentials $credentials): string
    {
        $user = htmlspecialchars($credentials->username(), ENT_XML1);
        $password = htmlspecialchars($credentials->password(), ENT_XML1);

        return '<wsse:Security xmlns:wsse="' . self::NAMESPACE . '">'
            . '<wsse:UsernameToken>'
            . '<wsse:Username>' . $user . '</wsse:Username>'
            . '<wsse:Password Type="' . self::PASSWORD_TYPE . '">' . $password . '</wsse:Password>'
            . '</wsse:UsernameToken></wsse:Security>';
    }

    public function soapHeader(SoapCredentials $credentials): \SoapHeader
    {
        $token = '<wsse:UsernameToken xmlns:wsse="' . self::NAMESPACE . '">'
            . '<wsse:Username>' . htmlspecialchars($credentials->username(), ENT_XML1) . '</wsse:Username>'
            . '<wsse:Password Type="' . self::PASSWORD_TYPE . '">'
            . htmlspecialchars($credentials->password(), ENT_XML1) . '</wsse:Password>'
            . '</wsse:UsernameToken>';

        return new \SoapHeader(
            self::NAMESPACE,
            'Security',
            new \SoapVar($token, XSD_ANYXML),
            true,
        );
    }
}
