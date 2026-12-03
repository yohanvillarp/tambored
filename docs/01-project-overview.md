# Cauce — visión del proyecto

Fecha de esta línea base: 3 de diciembre de 2026. La presentación pública prevista es el lunes 7 de diciembre de 2026.

## Implementado en local

Hay siete sitios con base de producción y variante `Development/Local`. El comando `tambored:sites:ensure` crea o reconoce sus páginas y puede repetirse. Camino y las rutas antiguas de TamboRed ya no tienen configuración de sitio; sus páginas de demostración siguen en la base. El detalle está en [04-multisite.md](04-multisite.md) y [09-deployment.md](09-deployment.md).

## Decisiones confirmadas

- Cauce es el nombre público del producto. No es una institución gubernamental ni sustituye servicios de Gob.pe.
- El nombre alude al cauce de un río: la circulación de información entre ciudadanos e instituciones.
- El caso de demostración es Puerto Maldonado y la provincia de Tambopata, en Madre de Dios, Perú. Manu y Tahuamanu quedan como incorporaciones futuras, no como portales implementados.
- Las problemáticas regionales pueden nombrarse. Los reportes, presupuestos, resoluciones y operaciones de la demostración son ficticios o se identifican como simulados.
- El repositorio Git sigue siendo `tambored` (`https://github.com/yohanvillarp/tambored.git`). El identificador DDEV sigue siendo `tambored`. No se renombra el directorio `/home/nikelyh/projects/tambored`.
- Hay una sola instalación TYPO3 14.3.12 para todos los portales.
- El trabajo de esta fase es de auditoría y documentación. La transformación funcional no empieza hasta que se apruebe este alcance.

## Hallazgos verificados

- El código publicado hoy sigue presentándose como TamboRed. La portada en `https://tambored.ddev.site/` renderiza el site package propio, el menú de tres páginas y el aviso de prototipo académico en el pie.
- Existe un segundo sitio, TamboRed Ambiental, en `https://tambored.ddev.site/portal-ambiental/`.
- El tema oficial Camino está instalado y tiene un árbol de páginas de demostración del Camino de Santiago. Ese contenido no pertenece al producto Cauce. La URL `https://tambored.ddev.site/camino/` responde 404 porque el sitio `tambored` captura todo el host. El detalle está en [04-multisite.md](04-multisite.md).
- Los siete hostnames nuevos de Cauce resuelven por HTTPS con el certificado mkcert y TYPO3 responde 404. En `https://cauce.ddev.site/` el motivo es «No site configuration found». DDEV ya no necesita otro cambio de hostnames para eso.

## Propuesta

Cauce se explica en el portal principal como plataforma tecnológica académica. Tambopata es la primera implementación. Los otros portales comparten la misma instalación y, cuando hablen de incidencias ciudadanas, el mismo modelo de datos.

El documento histórico [ARCHITECTURE.md](ARCHITECTURE.md) se conserva. Describe el prototipo anterior y principios que siguen valiendo. No describe los dominios ni el alcance actuales.

## Dependencias pendientes

- Aprobación del alcance mínimo de [02-requirements.md](02-requirements.md) y del orden de [12-roadmap.md](12-roadmap.md).
- Decisiones de Azure, DNS y certificados antes de prometer la URL pública del lunes. No se ha accedido a Azure.

## Riesgos

- Quedan cuatro días hasta la presentación. Siete portales completos, con IA multimodal y un despliegue nuevo, no caben en ese plazo sin recortar.
- El contenido visible vive en la base local, no en Git. Desplegar el código no reconstruye los árboles de páginas.

## Preguntas abiertas

- ¿La demostración del lunes puede concentrarse en el flujo del reporte ciudadano y dejar servicios, turismo y los territorios futuros como páginas explicativas?
- ¿Manu y Tahuamanu deben aparecer solo como texto de «próxima incorporación» en el portal principal?
