<?php

declare(strict_types=1);

namespace Open9\Cpe\Xml\Parser;

use DOMDocument;
use DOMXPath;
use Open9\Cpe\Core\Exception\CpeException;
use Open9\Cpe\Xml\NamespaceRegistry;

/**
 * Carga XML sin DTD, entidades externas ni red.
 */
final class SafeXml
{
    public const MAX_BYTES = 2_097_152;

    public function load(string $xml): DOMDocument
    {
        if ($xml === '') {
            throw new CpeException('El XML está vacío.');
        }

        if (strlen($xml) > self::MAX_BYTES) {
            throw new CpeException('El XML supera el límite de tamaño permitido.');
        }

        if (preg_match('/<!DOCTYPE/i', $xml) === 1 || preg_match('/<!ENTITY/i', $xml) === 1) {
            throw new CpeException('El XML contiene DTD o entidades y fue rechazado.');
        }

        $previous = libxml_use_internal_errors(true);
        $document = new DOMDocument();
        $document->resolveExternals = false;
        $document->substituteEntities = false;
        $loaded = $document->loadXML($xml, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if ($loaded !== true || $document->documentElement === null) {
            throw new CpeException('El XML no está bien formado.');
        }

        return $document;
    }

    public function xpath(DOMDocument $document): DOMXPath
    {
        $xpath = new DOMXPath($document);
        foreach (NamespaceRegistry::xpathMap() as $prefix => $uri) {
            $xpath->registerNamespace($prefix, $uri);
        }

        $root = $document->documentElement;
        if ($root !== null && $root->namespaceURI !== null && $root->namespaceURI !== '') {
            $xpath->registerNamespace('doc', $root->namespaceURI);
        }

        return $xpath;
    }

    public function stringValue(DOMDocument $document, string $expression): ?string
    {
        $xpath = $this->xpath($document);
        $query = $this->qualify($document, $expression);
        $result = $xpath->evaluate($query);
        if (!is_string($result) && !is_numeric($result)) {
            if ($result instanceof \DOMNodeList && $result->length > 0) {
                $node = $result->item(0);
                if ($node !== null) {
                    $value = trim($node->textContent ?? '');

                    return $value === '' ? null : $value;
                }
            }

            return null;
        }

        $value = trim((string) $result);

        return $value === '' ? null : $value;
    }

    private function qualify(DOMDocument $document, string $expression): string
    {
        $root = $document->documentElement;
        if ($root === null) {
            return $expression;
        }

        $local = $root->localName;
        $prefixed = '/' . $local . '/';
        if (str_starts_with($expression, $prefixed) || $expression === '/' . $local) {
            return '/doc:' . substr($expression, 1);
        }

        return $expression;
    }
}
