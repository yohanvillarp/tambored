# Cauce — visión del proyecto

Línea base técnica: 3 de diciembre de 2026. Una presentación no ordena el alcance ni la calidad.

## Implementado en local

Hay siete sitios con base de producción y variante `Development/Local`. El comando `tambored:sites:ensure` crea o reconoce sus páginas y puede repetirse. Camino y las rutas antiguas de TamboRed ya no tienen configuración de sitio; sus páginas de demostración siguen en la base. El detalle está en [04-multisite.md](04-multisite.md) y [09-deployment.md](09-deployment.md).

## Decisiones confirmadas

- Cauce es una organización ficticia de desarrollo territorial e innovación cívica orientada al bienestar ciudadano y al desarrollo sostenible de Madre de Dios. Integra una dimensión corporativa e institucional con un ecosistema de seis portales gubernamentales demostrativos sobre TYPO3 CMS. No es una empresa comercializadora de software ni una autoridad gubernamental real, y no sustituye servicios de Gob.pe.
- El nombre alude al cauce de un río: la circulación de información entre ciudadanos e instituciones.
- El caso de demostración es Puerto Maldonado y la provincia de Tambopata, en Madre de Dios, Perú. Manu y Tahuamanu quedan como incorporaciones futuras, no como portales implementados.
- Las problemáticas regionales pueden nombrarse. Los reportes, presupuestos, resoluciones y operaciones de la demostración son ficticios o se identifican como simulados.
- El repositorio Git sigue siendo `tambored` (`https://github.com/yohanvillarp/tambored.git`). El identificador DDEV sigue siendo `tambored`. No se renombra el directorio `/home/nikelyh/projects/tambored`.
- Hay una sola instalación TYPO3 14.3.12 para todos los portales.
- El producto comprende los siete portales y las capacidades de IA investigadas. El primer conjunto integrado no es el límite.

## Fuente editorial

El contenido que un editor debe poder cambiar sale de TYPO3. El inventario de portadas, páginas interiores y registros está en [11-editorial-inventory.md](11-editorial-inventory.md). Los principios están en [03-architecture.md](03-architecture.md).

## Hallazgos verificados

La configuración de sitios posterior a la auditoría dejó los siete portales respondiendo por HTTPS en sus hosts de DDEV. `tambored.ddev.site` ya no publica un sitio. El árbol de Camino sigue en la base, sin configuración de sitio. El detalle y las comprobaciones están en [04-multisite.md](04-multisite.md). La auditoría del estado anterior está en [research/current-state-audit.md](research/current-state-audit.md).

## Propuesta

Cauce se presenta en el portal principal (`cauce`) como una organización de desarrollo territorial e innovación cívica con identidad corporativa propia (misión, visión, valores, estructura funcional y líneas de actuación) conectada con sus seis portales gubernamentales demostrativos. Tambopata es la primera implementación territorial. Los otros portales comparten la misma instalación TYPO3 y, cuando tratan incidencias ciudadanas, el mismo modelo de datos.

El documento histórico [ARCHITECTURE.md](ARCHITECTURE.md) se conserva. Describe el prototipo anterior y principios que siguen valiendo. No describe los dominios ni el alcance actuales.

## Dependencias pendientes

- Orden de implementación en [12-roadmap.md](12-roadmap.md), regido por dependencias y calidad.
- Decisiones de Azure, DNS y certificados antes de crear infraestructura. No se ha accedido a Azure.

## Riesgos

- El contenido visible vive en la base local. Desplegar el código no reconstruye los árboles de páginas; para eso está `tambored:sites:ensure`.
- Tratar una capacidad de IA como hecha antes de probarla con esta cuenta produciría una demo que no se puede repetir.

## Preguntas abiertas

- ¿Manu y Tahuamanu deben aparecer solo como texto de «próxima incorporación» en el portal principal?
