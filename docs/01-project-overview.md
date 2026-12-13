# Cauce — visión del proyecto

Línea base técnica: 3 de diciembre de 2026. Una presentación no ordena el alcance ni la calidad.

## Implementado en local

Hay siete sitios con base de producción y variante `Development/Local`. El comando `tambored:sites:ensure` crea o reconoce sus páginas y puede repetirse. Camino y las rutas antiguas de TamboRed ya no tienen configuración de sitio; sus páginas de demostración siguen en la base. El detalle está en [04-multisite.md](04-multisite.md) y [09-deployment.md](09-deployment.md).

## Decisiones confirmadas

- Cauce se presenta como una empresa ficticia de desarrollo y gestión territorial orientada a Madre de Dios. Su portal corporativo reúne seis portales especializados sobre TYPO3. El contexto universitario corresponde al desarrollo y la evaluación del trabajo. El pie de página y el aviso legal aclaran el carácter ficticio de Cauce, su independencia gubernamental y el alcance de los datos simulados.
- El nombre alude al cauce de un río: la circulación de información entre ciudadanos e instituciones.
- La primera implementación territorial corresponde a Puerto Maldonado y la provincia de Tambopata, en Madre de Dios, Perú. Manu y Tahuamanu son posibles incorporaciones futuras.
- Las problemáticas regionales pueden nombrarse. Los reportes, presupuestos, resoluciones y operaciones simulados se identifican en su contexto.
- El repositorio Git sigue siendo `tambored` (`https://github.com/yohanvillarp/tambored.git`). El identificador DDEV sigue siendo `tambored`. No se renombra el directorio `/home/nikelyh/projects/tambored`.
- Hay una sola instalación TYPO3 14.3.12 para todos los portales.
- El producto comprende los siete portales y las capacidades de IA investigadas. El primer conjunto integrado no es el límite.

## Fuente editorial

El contenido que un editor debe poder cambiar sale de TYPO3. El inventario de portadas, páginas interiores y registros está en [11-editorial-inventory.md](11-editorial-inventory.md). Los principios están en [03-architecture.md](03-architecture.md).

## Hallazgos verificados

La configuración de sitios posterior a la auditoría dejó los siete portales respondiendo por HTTPS en sus hosts de DDEV. `tambored.ddev.site` ya no publica un sitio. El árbol de Camino sigue en la base, sin configuración de sitio. El detalle y las comprobaciones están en [04-multisite.md](04-multisite.md). La auditoría del estado anterior está en [research/current-state-audit.md](research/current-state-audit.md).

## Propuesta

El portal principal (`cauce`) comunica la misión, la visión, los valores, la estructura funcional y las líneas de actuación de la empresa. Conecta Tambopata, Participación, Transparencia, Servicios, Turismo y Ambiente. Tambopata es la primera implementación territorial. Los otros portales comparten la misma instalación TYPO3 y, cuando tratan incidencias ciudadanas, el mismo modelo de datos.

El documento histórico [ARCHITECTURE.md](ARCHITECTURE.md) se conserva. Describe el prototipo anterior y principios que siguen valiendo. No describe los dominios ni el alcance actuales.

## Estado de infraestructura y operación

- El orden de trabajo histórico y las dependencias técnicas se registran en [12-roadmap.md](12-roadmap.md).
- La pila de producción opera sobre una VM Linux en Azure con Docker Compose (TYPO3 14.3, PHP 8.4, MariaDB 11.8, Caddy 2), Cloudflare DNS y actualización automática de código mediante `systemd`. El detalle operativo está en [09-deployment.md](09-deployment.md).

## Riesgos

- El contenido visible vive en la base local. Desplegar el código no reconstruye los árboles de páginas; para eso está `tambored:sites:ensure`.
- La disponibilidad de una capacidad de IA en la cuenta requiere una prueba reproducible.

## Preguntas abiertas

- ¿Manu y Tahuamanu deben aparecer solo como texto de «próxima incorporación» en el portal principal?
