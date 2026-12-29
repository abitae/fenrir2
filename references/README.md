# Referencias locales SUNAT

Este directorio guarda copias locales de artefactos oficiales descargados para revisión.

- `references/sunat/` está ignorado por Git: no redistribuir binarios oficiales desde este repositorio.
- No colocar secretos, certificados privados, XML de clientes ni credenciales SOL.
- Los hashes y el estado de cada fuente se registran en `resources/sources-manifest.json`.
- Si un archivo no pudo descargarse, el sprint correspondiente queda bloqueado para las reglas que dependan de él.

Para repetir la verificación:

```bash
sha256sum references/sunat/*
```
