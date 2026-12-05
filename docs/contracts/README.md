# Contratos de integración

Estos documentos son la superficie estable entre el backend de Cauce y el frontend que construye Antigravity. El backend es dueño de las extensiones `cauce_ai` y `cauce_reports`. Un cambio de contrato se anuncia aquí antes de cambiar el comportamiento.

No describen la interfaz visual.

| Contrato | Contenido |
|---|---|
| [domain.md](domain.md) | Registros compartidos por los siete portales |
| [tambopata-editorial.md](tambopata-editorial.md) | Registros y variables Fluid de publicaciones y agenda |
| [reports.md](reports.md) | Flujo de reportes y HTTP JSON |
| [ai.md](ai.md) | Operaciones de Meta Model API y modo simulado |
| [indicators.md](indicators.md) | Cifras calculadas desde registros |

Las capacidades del proveedor están **documentadas** en la guía oficial consultada el 3 de diciembre de 2026 ([API fundamentals](https://dev.meta.ai/docs/cookbook/api-fundamentals), [visión general](https://dev.meta.ai/docs/overview)). Ninguna se ha verificado con la cuenta del proyecto. Hasta esa autorización, el runtime usa `CAUCE_AI_MODE=simulated`.
