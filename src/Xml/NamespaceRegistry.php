<?php

declare(strict_types=1);

namespace Open9\Cpe\Xml;

/**
 * Namespaces UBL 2.1 y extensiones usadas por los documentos SUNAT.
 * Los URI de documento salen del estándar UBL y de las raíces TAG UBL de SUN-03/SUN-10.
 */
final class NamespaceRegistry
{
    public const CBC = 'urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2';

    public const CAC = 'urn:oasis:names:specification:ubl:schema:xsd:CommonAggregateComponents-2';

    public const EXT = 'urn:oasis:names:specification:ubl:schema:xsd:CommonExtensionComponents-2';

    public const DS = 'http://www.w3.org/2000/09/xmldsig#';

    public const DESPATCH_ADVICE = 'urn:oasis:names:specification:ubl:schema:xsd:DespatchAdvice-2';

    public const INVOICE = 'urn:oasis:names:specification:ubl:schema:xsd:Invoice-2';

    public const CREDIT_NOTE = 'urn:oasis:names:specification:ubl:schema:xsd:CreditNote-2';

    public const DEBIT_NOTE = 'urn:oasis:names:specification:ubl:schema:xsd:DebitNote-2';

    public const APPLICATION_RESPONSE = 'urn:oasis:names:specification:ubl:schema:xsd:ApplicationResponse-2';

    public const SUMMARY_DOCUMENTS = 'urn:sunat:names:specification:ubl:peru:schema:xsd:SummaryDocuments-1';

    public const VOIDED_DOCUMENTS = 'urn:sunat:names:specification:ubl:peru:schema:xsd:VoidedDocuments-1';

    public const SAC = 'urn:sunat:names:specification:ubl:peru:schema:xsd:SunatAggregateComponents-1';

    /**
     * @return array<string, string>
     */
    public static function gre(): array
    {
        return [
            '' => self::DESPATCH_ADVICE,
            'cac' => self::CAC,
            'cbc' => self::CBC,
            'ext' => self::EXT,
            'ds' => self::DS,
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function invoice(): array
    {
        return [
            '' => self::INVOICE,
            'cac' => self::CAC,
            'cbc' => self::CBC,
            'ext' => self::EXT,
            'ds' => self::DS,
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function xpathMap(): array
    {
        return [
            'cac' => self::CAC,
            'cbc' => self::CBC,
            'ext' => self::EXT,
            'ds' => self::DS,
            'sac' => self::SAC,
        ];
    }
}
