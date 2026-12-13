# Indicadores

`GET /cauce/api/indicators` calcula cifras con PHP a partir de `tx_caucereports_report`. Un modelo generativo no interviene.

```json
{
  "source": "tx_caucereports_report",
  "generatedBy": "code",
  "countsByStatus": {
    "pending_moderation": 0,
    "published": 0,
    "in_intervention": 0,
    "resolved": 0,
    "rejected": 0
  },
  "countsByScope": {
    "participacion": 0,
    "ambiente": 0
  },
  "publicTotal": 0,
  "ambiente": {
    "total": 0,
    "published": 0,
    "in_intervention": 0,
    "resolved": 0,
    "byCategory": {}
  }
}
```

`publicTotal` suma `published`, `in_intervention` y `resolved`. `countsByScope` y `ambiente` cuentan solo esos mismos estados. `ambiente.byCategory` usa los identificadores de categoría y agrupa las referencias ausentes en `sin_categoria`. Los reportes borrados quedan fuera. Los casos simulados publicados cuentan como registros del sistema.

Cada cifra se puede contrastar con `GET /cauce/api/reports/public` para los estados públicos y con el módulo Lista para el resto.

`publicByScopeStatus` cruza ámbito y estado visible para el filtro de Indicadores. Las claves son `participacion` y `ambiente`. Cada ámbito devuelve `published`, `in_intervention` y `resolved`, con ceros si no existen registros. El desglose general del portal permanece disponible.
