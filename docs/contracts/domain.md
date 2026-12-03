# Dominio compartido

Una sola familia de registros sirve a participación, ambiente y transparencia. No hay una tabla de reportes por portal. El ámbito (`scope`) y la categoría distinguen el caso.

Carpeta de sistema: página uid `250`, título «Registros Cauce», doktype folder. La crea `cauce:reports:ensure`. Los registros viven ahí, no dentro de cada árbol de portal.

## Territorios — `tx_caucereports_territory`

| Campo | Uso |
|---|---|
| `identifier` | Clave estable: `tambopata`, `manu`, `tahuamanu` |
| `title` | Nombre visible |
| `active` | Solo un territorio activo acepta reportes nuevos |

Tambopata nace activo. Manu y Tahuamanu existen para la expansión y nacen inactivos.

## Departamentos — `tx_caucereports_department`

Claves iniciales: `obras`, `limpieza`, `medio_ambiente`, `servicios_publicos`, `revision_manual`.

## Categorías — `tx_caucereports_category`

| `identifier` | `scope` | Departamento por defecto |
|---|---|---|
| `bache` | `participacion` | `obras` |
| `residuos` | `ambos` | `limpieza` |
| `inundacion` | `ambos` | `medio_ambiente` |
| `alumbrado` | `participacion` | `servicios_publicos` |
| `senalizacion` | `participacion` | `obras` |
| `espacio_publico` | `ambos` | `servicios_publicos` |
| `otro` | `ambos` | `revision_manual` |

`scope` de la categoría admite `participacion`, `ambiente` o `ambos`. El reporte guarda el ámbito concreto elegido por la persona.

## Reportes — `tx_caucereports_report`

Campos confirmados por una persona: `scope`, `territory`, `category`, `department`, `title`, `description`, `latitude`, `longitude`, `location_consent`.

`ai_proposal` guarda la última propuesta del modelo en JSON. No es la categoría confirmada. `public_code` es el identificador externo (`CAU-` más fecha y sufijo).

Estados:

| Estado | Significado |
|---|---|
| `pending_moderation` | Recién enviado. No sale en el mapa público |
| `published` | Moderado y visible |
| `in_intervention` | Hay una intervención abierta |
| `resolved` | Intervención cerrada |
| `rejected` | No se publica |

Transiciones permitidas: pendiente → publicado o rechazado; publicado → en intervención; en intervención → resuelto. Rechazado y resuelto no cambian.

La ubicación es el punto consentido del reporte. El recuadro aceptado es Madre de Dios: latitud de -13.5 a -9.8 y longitud de -72.5 a -68.5. No se leen coordenadas EXIF.

## Evidencias — `tx_caucereports_evidence`

Una fila por archivo FAL. `role` es `before` o `after`. `sha256` es el del archivo ya regrabado. El almacenamiento `cauce-reports-private` apunta a `var/caucereports/` y queda marcado como no público.

Formatos aceptados: JPEG, PNG y WebP, hasta 5 MB. El servidor regraba la imagen a JPEG de como máximo 1280 px y descarta los metadatos.

## Historial y seguimiento — `tx_caucereports_status_event`

Cada cambio de estado, y cada nota de seguimiento con el mismo estado de origen y destino, es una fila. `actor` es `citizen`, `moderator` o `system`.

## Intervenciones — `tx_caucereports_intervention`

Una intervención pertenece a un reporte y a un departamento. Estados: `active` y `done`. Al crearla, el reporte pasa a `in_intervention`. Al cerrarla, el reporte pasa a `resolved`. La evidencia posterior usa `role=after`.

## Moderación

`cauce:reports:transition <publicCode> publish|reject|intervene|resolve [nota]`. Publicar o rechazar exige el estado `pending_moderation`.

## Administración

Los registros se editan con el módulo Lista de TYPO3 sobre la carpeta 250. Los permisos de grupo todavía no aíslan los portales; eso queda pendiente y no se improvisa aquí.
