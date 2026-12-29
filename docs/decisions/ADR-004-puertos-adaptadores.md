# ADR-004 — Puertos y adaptadores, sin Laravel en el núcleo

- Estado: aceptada
- Fecha: 29/12/2026
- Sprint: 0

## Decisión

El dominio no dependerá de Laravel, HTTP concreto, SOAP ni reloj global. HTTP se expresará con PSR-18/17/7. El cliente concreto lo aporta el integrador o un adaptador futuro.

## Consecuencias

Sprint 0 declara las interfaces PSR como dependencia, sin fijar Guzzle ni otro cliente.
