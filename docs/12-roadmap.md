# Hoja de ruta

La auditoría de partida es del 3 de diciembre de 2026. El orden siguiente no depende de una fecha de presentación.

La base técnica local de sitios y árboles ya está hecha. Las interfaces de producto y los módulos de IA siguen sin implementarse. Una capacidad se da por hecha cuando el recorrido correspondiente queda verificado, no cuando existe un esqueleto.

## Decisiones confirmadas

- DDEV no se reconfigura otra vez para los hostnames que ya resuelve.
- No se accede a Azure sin autorización.
- El primer conjunto integrado es el reporte de un bache y su consecuencia editorial, descrito en [02-requirements.md](02-requirements.md). Después siguen el resto de portales y las capacidades de IA de la visión.

## Hechos que ordenan el trabajo

1. Los siete sitios locales resuelven por HTTPS con `Development/Local`.
2. Los árboles iniciales salen de `tambored:sites:ensure`. El contenido editorial rico sigue viviendo en la base, no en Git.
3. Hay un Compose de borrador y un workflow que solo valida Composer. No hay pruebas de extensión ni imagen construida.
4. La IA del proveedor está documentada y no está probada con esta cuenta. El cliente común precede a la clasificación, a SAM, al PDF y a la voz.

## Hecho en esta fase

1. Skills revisadas en `.agents/skills/`, con enlaces para Cursor y Antigravity.
2. Commits locales de hostnames, HTTPS, workspaces y el guardia de etapas. Sin push.
3. Contexto `Development/Local` comprobado en CLI y en la web.
4. Respaldo `var/backups/pre-cauce-sites-2026-12-03.sql.gz`.
5. Siete sitios, árboles idempotentes y retirada de la configuración pública de TamboRed y Camino.
6. Borrador de Compose y workflow que solo valida Composer. Azure no se ha tocado.

## Orden siguiente

Cada bloque espera al anterior cuando consume sus registros. Dentro de un bloque, la calidad y la seguridad mandan sobre el número de pantallas.

1. Cliente de IA único: esquema, tiempos, reintentos, registro, tope de uso y degradación. Una prueba con imagen ficticia, cuando haya autorización para usar la clave.
2. `cauce_reports`: alta confirmada, clasificación asistida, moderación, mapa, estados e historial. Participación y ambiente leen el mismo modelo.
3. Intervención, comparación de evidencias e indicador de transparencia calculado en PHP.
4. Comunicado institucional revisado por un editor, con borrador asistido.
5. Documentos de transparencia con el archivo original y extracción citada.
6. SAM 3.1 como superposición orientativa, sin medidas físicas.
7. Voz, catálogo de trámites con interfaz generativa, y turismo con itinerarios y postales. Cada uno reutiliza el cliente de IA y el contenido ya administrado en TYPO3.
8. Permisos de editor para los árboles nuevos y, si el comunicado lo necesita, los workspaces ya existentes.
9. Pruebas del recorrido y endurecimiento del despliegue descrito en [09-deployment.md](09-deployment.md). El arranque en Azure espera autorización, digest de imágenes y certificado.

El renombre de `tambored_sitepackage` se hace cuando deje de arrastrar identificadores de sitio, no como un reemplazo masivo de textos.

## Dependencias pendientes

- Decisión de infraestructura: región, tamaño, créditos, proxy y certificado para nombres de dos niveles bajo `cauce.nikelyh.com`.
- Autorización explícita antes de leer o configurar una clave de Meta, y antes de tocar Azure.

## Riesgos

- Un despliegue que importe la base local encima de producción borraría datos reales del servidor.
- Conectar SAM, voz o PDF sin el cliente común repetiría credenciales, timeouts y registros en cada portal.
- El guardia de etapas revierte un salto después de aplicarlo. Conviene un rechazo previo antes de apoyarse en él para la publicación.

## Preguntas abiertas

- ¿Quién ejecuta DNS y la VM cuando el despliegue esté listo para salir de local?
