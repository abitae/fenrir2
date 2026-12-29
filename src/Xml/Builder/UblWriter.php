<?php

declare(strict_types=1);

namespace Open9\Cpe\Xml\Builder;

use DOMDocument;
use DOMElement;
use Open9\Cpe\Core\Exception\CpeException;
use Open9\Cpe\Xml\NamespaceRegistry;

final class UblWriter
{
    private DOMDocument $document;

    private DOMElement $root;

    /**
     * @param array<string, string> $namespaces
     */
    public function __construct(string $rootLocalName, array $namespaces)
    {
        $this->document = new DOMDocument('1.0', 'UTF-8');
        $this->document->formatOutput = false;
        $default = $namespaces[''] ?? null;
        if ($default === null) {
            throw new CpeException('El constructor UBL requiere namespace por defecto.');
        }

        $root = $this->document->createElementNS($default, $rootLocalName);
        if (!$root instanceof DOMElement) {
            throw new CpeException('No se pudo crear el elemento raíz UBL.');
        }

        foreach ($namespaces as $prefix => $uri) {
            if ($prefix === '') {
                continue;
            }
            $root->setAttributeNS('http://www.w3.org/2000/xmlns/', 'xmlns:' . $prefix, $uri);
        }

        $this->document->appendChild($root);
        $this->root = $root;
    }

    public function root(): DOMElement
    {
        return $this->root;
    }

    public function document(): DOMDocument
    {
        return $this->document;
    }

    public function appendSignaturePlaceholder(): DOMElement
    {
        $extensions = $this->element($this->root, NamespaceRegistry::EXT, 'ext:UBLExtensions');
        $extension = $this->element($extensions, NamespaceRegistry::EXT, 'ext:UBLExtension');

        return $this->element($extension, NamespaceRegistry::EXT, 'ext:ExtensionContent');
    }

    public function cbc(DOMElement $parent, string $name, string $value): DOMElement
    {
        return $this->text($parent, NamespaceRegistry::CBC, 'cbc:' . $name, $value);
    }

    public function cac(DOMElement $parent, string $name): DOMElement
    {
        return $this->element($parent, NamespaceRegistry::CAC, 'cac:' . $name);
    }

    public function text(DOMElement $parent, string $namespace, string $qualifiedName, string $value): DOMElement
    {
        $element = $this->element($parent, $namespace, $qualifiedName);
        $element->appendChild($this->document->createTextNode($value));

        return $element;
    }

    public function element(DOMElement $parent, string $namespace, string $qualifiedName): DOMElement
    {
        $element = $this->document->createElementNS($namespace, $qualifiedName);
        if (!$element instanceof DOMElement) {
            throw new CpeException('No se pudo crear el nodo ' . $qualifiedName);
        }
        $parent->appendChild($element);

        return $element;
    }

    public function toXml(): string
    {
        $xml = $this->document->saveXML();
        if ($xml === false) {
            throw new CpeException('No se pudo serializar el XML UBL.');
        }

        return $xml;
    }
}
