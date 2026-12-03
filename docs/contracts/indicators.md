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
  "publicTotal": 0
}
```

`publicTotal` suma `published`, `in_intervention` y `resolved`. `countsByScope` cuenta solo esos mismos estados. Los reportes borrados no entran.

Cada cifra se puede contrastar con `GET /cauce/api/reports/public` para los estados públicos y con el módulo Lista para el resto.
