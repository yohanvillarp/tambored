# Indicadores

`GET /cauce/api/indicators` calcula cifras con PHP a partir de `tx_caucereports_report`. Un modelo generativo no interviene.

```json
{
  "source": "tx_caucereports_report",
  "generatedBy": "code",
  "countsByStatus": {
    "pending_moderation": 0,
    "needs_information": 0,
    "published": 0,
    "in_intervention": 0,
    "resolved": 0,
    "rejected": 0
  },
  "countsByScope": {
    "participacion": 0,
    "ambiente": 0
  },
  "receivedTotal": 0,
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

Los campos de primer nivel describen exclusivamente la actividad operativa. `receivedTotal` acumula los reportes vigentes de esa procedencia, incluidos los que esperan revisión, requieren información o fueron cerrados sin publicación. `countsByStatus` desglosa sus estados actuales.

`publicTotal` suma `published`, `in_intervention` y `resolved`. `countsByScope`, `ambiente`, `publicByScopeStatus` y `publicByCategory` desglosan esos mismos casos por ámbito, estado o categoría. Las categorías ausentes se agrupan en `sin_categoria`.

`participationByOrigin` contiene el mismo cálculo para `operational` y `synthetic`. Para comprobar su total público, filtra `GET /cauce/api/reports/public` por la procedencia correspondiente. Los registros de prueba, referencias y reportes borrados quedan fuera de ambas series.

`historicalBySource` cuenta los registros históricos importados por conjunto oficial. La biblioteca documental conserva los metadatos, cobertura, unidades y enlaces originales de cada fuente. Las unidades de conjuntos diferentes se presentan por separado.

Las tablas territoriales de Transparencia usan los agregados de `dataset` en el contrato documental. OEFA cuenta áreas por identificador de unidad fiscalizable. INDECI cuenta códigos de emergencia. Ambos se restringen al departamento indicado en el extracto. MININTER suma las denuncias del agregado provincial y presenta las modalidades conservadas, sin deduplicación a nivel de denuncia ni serie mensual. Los conteos territoriales depurados pueden diferir del número de filas históricas importadas.
