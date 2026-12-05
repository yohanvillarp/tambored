# Publicaciones y agenda de Tambopata

La portada consume dos variables de Fluid, `tambopataPublications` y `tambopataAgenda`. Las entrega el Site Set de `tambored_sitepackage` en la raíz de Tambopata. El origen es `tx_tamboredsitepackage_activity`, un registro editorial con localización y Workspaces. Se administra desde el módulo Lista de TYPO3 sobre la raíz de Tambopata, UID 9.

| Campo por entrada | Tipo y uso |
|---|---|
| `data.uid` | UID del registro para un ancla de detalle dentro de la portada |
| `data.kind` | `publication` o `event` |
| `data.title` | Texto del titular |
| `data.activity_date` | Timestamp Unix de la fecha de publicación o del inicio. Mostrar en hora de Lima |
| `data.author` | Firma pública elegida por el editor |
| `data.summary` | Resumen opcional en texto |
| `data.bodytext` | Detalle de texto enriquecido. Renderizar con `f:format.html` |
| `categories.0.data.title` | Etiqueta de una categoría nativa guardada en la raíz del portal. Puede faltar si la categoría dejó de ser visible |
| `images.0` | Referencia FAL opcional. Usar sus metadatos de accesibilidad |

Las publicaciones se ordenan de más reciente a más antigua. La agenda se ordena por fecha de inicio ascendente. Cada lista entrega hasta cinco registros. Los campos de visibilidad nativos definen cuándo se muestra una entrada. Configura la fecha de fin de visibilidad para retirar una actividad pasada de la agenda. La fecha mostrada también sirve para comunicar actividades futuras y es independiente de la visibilidad.

Ambas variables pueden contener una lista vacía. El parcial `Portals/TambopataHome` muestra su estado vacío según esas listas. El detalle usa el mismo registro. Los comunicados ligados a reportes conservan su flujo y su contrato en [reports.md](reports.md).
