# Hoja de ruta

Fecha de corte de la auditoría: jueves 3 de diciembre de 2026. Presentación: lunes 7 de diciembre de 2026.

La base técnica local de sitios y árboles ya está hecha. Las interfaces definitivas y los módulos de IA siguen sin implementarse.

## Decisiones confirmadas

- Esta fase solo documenta y propone.
- DDEV no se reconfigura otra vez para los hostnames que ya resuelve.
- No se accede a Azure en esta fase.
- El flujo demostrable es el reporte de un bache y su consecuencia editorial, descrito en [02-requirements.md](02-requirements.md).

## Hallazgos que ordenan el trabajo

1. Los dominios nuevos no tienen sitio TYPO3. El certificado y DDEV ya están bien.
2. El contexto efectivo es `Production` en CLI y, por el mismo entorno heredado, en la web. Las variantes de base no pueden distinguir DDEV de producción hasta que eso cambie.
3. El contenido de Cauce no está en Git. Un despliegue de código llega con la base vacía de páginas de producto.
4. No hay Compose de producción, ni workflow de GitHub Actions, ni pruebas automatizadas.
5. La IA del proveedor está documentada y no está probada con esta cuenta.

## Hecho en esta fase

1. Skills revisadas en `.agents/skills/`, con enlaces para Cursor y Antigravity.
2. Commits locales de hostnames, HTTPS, workspaces y el guardia de etapas. Sin push.
3. Contexto `Development/Local` comprobado en CLI y en la web.
4. Respaldo `var/backups/pre-cauce-sites-2026-12-03.sql.gz`.
5. Siete sitios, árboles idempotentes y retirada de la configuración pública de TamboRed y Camino.
6. Borrador de Compose y workflow que solo valida Composer. Azure no se ha tocado.

## Propuesta — antes del lunes

El orden que queda:

1. Decidir con la investigación de Antigravity si SAM, voz y PDF entran en la demo, sin bloquear el reporte.
2. Implementar `cauce_reports`: alta confirmada, clasificación asistida con alternativa manual, moderación, mapa y estados.
3. Calcular un indicador de transparencia desde esos registros y publicar un comunicado editado a mano.
4. Autorizar el primer arranque en Azure usando [09-deployment.md](09-deployment.md), fijando imágenes y certificado antes de exponerlo.

La prueba de Meta Model API puede ir en paralelo con los pasos 6 y 7, con una imagen ficticia. Si falla o no hay clave, el formulario se entrega con selección manual.

## Propuesta — después de la presentación

- Segmentación, voz, PDF con referencias, trámites y turismo administrable.
- Renombre coordinado del site package, solo si sigue haciendo falta.
- Pruebas de extensión y una prueba de humo de los hosts.
- Workspaces aplicados al comunicado, reutilizando los grupos que ya existen, si el estado simple se queda corto.
- Vendorizar en `.agents/skills/` las skills elegidas, en el commit fijado y con su aviso de licencia.

## Dependencias pendientes

- Aprobación de este documento.
- Decisión de infraestructura: región, tamaño, créditos, proxy y certificado para nombres de dos niveles bajo `cauce.nikelyh.com`.
- Autorización explícita antes de leer o configurar una clave de Meta, y antes de tocar Azure.

## Riesgos

- El paso 9 no publica el sitio. Si la presentación exige una URL pública el lunes y Azure se decide el domingo, el despliegue es el riesgo principal, por encima de las plantillas.
- Un cambio de bases con el contexto todavía en `Production` apuntaría los enlaces locales a `nikelyh.com`.
- Meter SAM, voz y siete paquetes en los mismos días deja el reporte sin cerrar.

## Preguntas abiertas

- ¿Se autoriza el paso 3, el contexto `Development/Local`, como primer cambio de la siguiente fase?
- ¿Quién ejecuta la parte de DNS y de la VM mientras el código avanza en local?
