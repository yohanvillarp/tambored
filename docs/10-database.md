# Base de datos: MariaDB, PostgreSQL y Neon

Evaluación del 3 de diciembre de 2026. No se modificó la base actual ni sus volúmenes. No se creó un segundo proyecto: la conclusión sale del código instalado, de los contratos de Cauce y de la documentación vigente de TYPO3, DDEV, Neon y MariaDB.

## Decisión

Conviene **conservar MariaDB 11.8 como única base de TYPO3**.

PostgreSQL no sustituye a MariaDB en este producto. Tiene sentido más adelante como **servicio especializado**, en la misma máquina que PHP, y solo si aparece una necesidad que MariaDB no cubra: polígonos e intersecciones con PostGIS, o un índice vectorial distinto del `VECTOR` que MariaDB 11.8 ya trae. Neon no debe alojar el CMS.

## Compatibilidad de TYPO3 14.3.12

TYPO3 14.3.12 admite PostgreSQL de forma oficial. [get.typo3.org](https://get.typo3.org/version/14.3) pide PostgreSQL `>= 10.0`, PHP `pdo_pgsql` y `pgsql`, y los privilegios `SELECT`, `INSERT`, `UPDATE`, `DELETE`, `CREATE`, `DROP`, `INDEX`, `ALTER`, tablas temporales, vistas y rutinas. La guía de [requisitos 14.3](https://docs.typo3.org/m/typo3/reference-coreapi/14.3/en-us/Administration/Installation/SystemRequirements/Index.html) cita la imagen `postgres:15` como referencia Docker.

El núcleo instalado tiene plataforma propia para PostgreSQL (`TYPO3\CMS\Core\Database\Platform\PostgreSQLPlatform`) y, en `DataHandler`, ajusta la secuencia después de un `INSERT` con uid forzado. El identificador máximo que TYPO3 reserva para PostgreSQL es de 63 caracteres (`PlatformInformation`). Los nombres actuales (`tx_caucereports_status_event`, `tx_cauceai_operation`) caben.

Eso significa que una instalación nueva puede arrancar en PostgreSQL. No significa que esta instalación, ya poblada en MariaDB 11.8, deba moverse. La matriz oficial de MariaDB llega hasta `10.99.99`. Este proyecto ya corre 11.8, que es el valor por defecto de DDEV y la primera LTS de MariaDB con tipo `VECTOR`. El funcionamiento observado aquí pesa más que el tope escrito de la matriz.

## Extensiones

| Pieza | Consultas | Efecto de un cambio de motor |
|---|---|---|
| Núcleo, Workspaces, Camino, Fluid, Form, SEO | Esquema y consultas de TYPO3, portables en el núcleo | Habría que reinstalar y volver a probar. Camino no se ha ejecutado sobre PostgreSQL en este repositorio |
| `cauce_reports`, `cauce_ai` | QueryBuilder y DataHandler | Portables, salvo el día en que una columna `VECTOR` o `geometry` entre en una tabla que TYPO3 compara |
| `tambored:sites:ensure` | `information_schema.TABLES.AUTO_INCREMENT` y `ALTER TABLE pages AUTO_INCREMENT` | SQL de MariaDB. En PostgreSQL hay que mover la secuencia, que es justo lo que `DataHandler` ya hace al insertar un uid forzado |

No hay otra sentencia específica de MariaDB en `packages/`. El catálogo, los reportes y el registro de operaciones de IA pasan por Doctrine DBAL.

## Portabilidad y migración de lo que ya existe

DBAL cubre el código nuevo. No convierte un volcado de MariaDB en un clúster de PostgreSQL.

DDEV documenta `ddev utility migrate-database` solo entre MySQL y MariaDB. Un cambio de motor exige exportar, destruir el volumen y volver a importar. Un volcado `mysqldump` no es un script de PostgreSQL: cambian el autoincremento, las comillas, los tipos `tinyint` de los booleanos, el orden no determinista sin `ORDER BY` y las secuencias.

Los árboles de Cauce dependen de uids fijos (9, 13, 200–241, 250 y el centinela 299) escritos en `config/sites/*/config.yaml`. Esos uids pueden insertarse en PostgreSQL, y el núcleo avanza la secuencia para que el siguiente registro no choque. Hay que repetir la semilla con `tambored:sites:ensure` y `cauce:reports:ensure` sobre una base vacía, no reescribir a mano el SQL. Los archivos de `fileadmin` y de `var/caucereports/` no viajan con el motor.

Mientras esa prueba no exista en un proyecto aparte, la migración completa es un riesgo de contenido sin un beneficio para el CMS.

## PostGIS y vectores

Los reportes guardan `latitude` y `longitude` como decimales. La distancia de 80 m y el recuadro de Madre de Dios se calculan en PHP (`Cauce\Reports\Domain\Geo`). Para puntos y ese volumen, PostGIS no mejora el modelo. Hace falta cuando haya polígonos de barrios, cuencas o áreas de intervención y consultas de contención o intersección.

PostGIS y pgvector están en Neon, también en el plan gratuito (`CREATE EXTENSION`). Un PostgreSQL autogestionado los instala igual. MariaDB no tiene PostGIS. Sí tiene, desde 11.8, columnas `VECTOR(N)` e índice HNSW con distancia coseno. La búsqueda semántica de documentos puede vivir ahí, en una tabla que el comparador de esquema de TYPO3 no administre.

Ni PostGIS ni pgvector deben añadirse como columnas de una tabla TCA. El actualizador de esquema de TYPO3 no conoce `geometry` ni `vector` de PostgreSQL y puede intentar «corregir» la tabla. El patrón sano es un esquema o una base aparte, con datos que se pueden reconstruir desde FAL y desde los reportes.

## Neon: TLS, latencia, pooling y plan gratuito

Neon exige TLS en todas las conexiones y admite `sslmode=verify-full`. Eso encaja con no desactivar la validación TLS. TYPO3 puede indicarlo en la conexión Doctrine, pero nadie lo ha probado en este proyecto.

El agrupador de Neon es PgBouncer en modo transacción. La conexión vuelve al grupo al terminar cada transacción. No admite `SET` de sesión, `LISTEN/NOTIFY`, bloqueos de aviso de sesión ni `PREPARE` SQL. Sí reescribe las sentencias preparadas del protocolo, con `max_prepared_statements=1000`. Doctrine usa ese protocolo, así que el caso habitual puede funcionar. Las migraciones de esquema, `pg_dump` y el ajuste de secuencias deben ir por la conexión directa, no por el host `-pooler`. Es una doble configuración fácil de equivocar y no está ensayada con TYPO3.

Cada página de TYPO3 abre muchas consultas. Una base en otra región suma esa latencia a cada una. MariaDB en la misma VM no. El plan gratuito, según la [ficha de Neon actualizada el 3 de noviembre de 2026](https://neon.com/faqs/free-plan-limits-and-quotas), añade otros límites:

| Recurso | Plan gratuito |
|---|---|
| Cómputo | 100 CU-hora por proyecto y mes. Un cómputo de 0,25 CU encendido todo el mes supera esa bolsa |
| Escala a cero | A los 5 minutos de inactividad. No se puede desactivar |
| Almacenamiento | 1 GB por proyecto |
| Transferencia pública | 5 GB por proyecto y mes |
| Historial de restauración | 6 horas, con tope de 1 GB de cambios |
| Al agotar cómputo o transferencia | El cómputo se suspende hasta el mes siguiente. Los datos no se borran, pero el sitio deja de conectar |

La caché de páginas de esta instalación está en base de datos. Un CMS público no cabe en un cómputo que se apaga a los cinco minutos y que no puede permanecer encendido todo el mes dentro de la bolsa gratuita.

## DDEV y producción

DDEV 1.25 admite PostgreSQL 9 a 18 y MariaDB 11.8. Cambiar `.ddev/config.yaml` a Postgres no convierte el volumen actual: hay que resetear la base. Por eso no se ha hecho. Un Postgres local solo sería paridad útil el día en que existiera un servicio especializado en Postgres. No acerca MariaDB a Neon.

Neon no ofrece una MariaDB compatible. No hay un modo en el que el desarrollo siga en MariaDB y la producción del CMS sea Neon sin una migración real.

## Comparación

| Criterio | MariaDB en la VM | PostgreSQL en la misma VM | Neon |
|---|---|---|---|
| TYPO3 14.3.12 | En uso, con el árbol y los reportes actuales | Soportado, sin ensayo en este repositorio | El mismo soporte de PostgreSQL, más red y agrupador |
| Latencia | Local | Local | Una ida y vuelta de red por consulta |
| PostGIS | No | Instalable | Incluido |
| Búsqueda vectorial | `VECTOR` e índice HNSW en 11.8 | pgvector | pgvector en todos los planes |
| Operación | Un motor, copias en el volumen `db` | Otro motor que hay que respaldar | Plan gratuito que suspende el cómputo; las copias de 6 horas no reemplazan un respaldo propio |
| Migración desde hoy | Ninguna | Volcado no portable, secuencias y uids fijos | La misma migración y, además, TLS, pooling y región |

## Qué hacer cuando haga falta geo o semántica

1. Mantener coordenadas y duplicados por distancia en PHP mientras sean puntos.
2. Si hace falta un índice vectorial, crearlo primero en MariaDB 11.8, fuera de las tablas que TYPO3 compara, con los vectores regenerables desde los documentos.
3. Abrir un PostgreSQL separado, en la misma VM, solo cuando PostGIS sea un requisito real. Neon queda como opción de ese servicio si el volumen es pequeño y los datos se pueden reconstruir, no como base del CMS y no en el plan gratuito para un sitio que deba responder siempre.

## Fuentes

- [Requisitos de TYPO3 14.3](https://docs.typo3.org/m/typo3/reference-coreapi/14.3/en-us/Administration/Installation/SystemRequirements/Index.html)
- [TYPO3 14.3.12 en get.typo3.org](https://get.typo3.org/version/14.3)
- `vendor/typo3/cms-core/Classes/DataHandling/DataHandler.php`, ajuste de secuencias de PostgreSQL
- [Tipos de base de DDEV](https://docs.ddev.com/en/stable/users/extend/database-types/)
- [Límites del plan gratuito de Neon](https://neon.com/faqs/free-plan-limits-and-quotas)
- [Agrupación de conexiones de Neon](https://neon.com/docs/connect/connection-pooling)
- [pgvector en Neon](https://neon.com/docs/extensions/pgvector) y PostGIS en su [lista de extensiones](https://neon.com/docs/extensions/pg-extensions)
- [VECTOR en MariaDB 11.8](https://mariadb.com/docs/server/reference/sql-structure/vectors/vector-overview)
