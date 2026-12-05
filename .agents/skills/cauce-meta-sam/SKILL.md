---
name: cauce-meta-sam
description: Integra y diagnostica la segmentación y el seguimiento de SAM 3.1 en Cauce. Úsala al trabajar con image.segment, la capa de Participación, resultados sin coincidencias, prompts visuales o el parser de Meta Model API.
---

# SAM 3.1 en Cauce

Consulta [el contrato de IA](../../../docs/contracts/ai.md) para la interfaz de Cauce. Lee [el contrato del proveedor](references/meta-model-api.md) al modificar prompts, transporte, geometría o el parser. La documentación oficial de Meta prevalece sobre los informes históricos.

## Diagnosticar resultados vacíos

- Compara el resultado de la API con lo que muestra Participación. Una respuesta completada y validada con `boxes: []` significa que la salida interpretada no contiene coincidencias. `fallback: true` significa que la operación falló. Una fila de caché puede repetir un resultado antiguo.
- Verifica la frase que usa el cliente. Una categoría como «Bache» debe corresponder a un concepto visible y concreto. Evita usar por defecto un comentario ciudadano completo como prompt. La clasificación puede sugerir un concepto y la persona conserva la decisión.
- Revisa si el parser recoge el texto final de Responses. Comprueba fragmentos, texto final, ausencia legítima de detecciones y corte de conexión. El log de Cauce guarda la salida normalizada y no permite deducir qué eventos SSE recibió una llamada histórica.
- Para confirmar la detección en vivo se necesita una muestra con un objeto reconocible y una frase que lo nombre. Empieza con pruebas HTTP simuladas. Ejecuta una prueba facturable solo con autorización explícita y dentro del número de solicitudes autorizado.

## Mantener el contrato

Conserva el JPEG regrabado, el modelo estándar `sam-3.1` y la clave del lado del servidor. Devuelve cajas relativas a la imagen y `physical_measurement: false`. Las máscaras y el seguimiento necesitan su propio contrato si se incorporan al producto. Coordina con Antigravity los cambios que afecten al frontend.

Reutiliza `OperationServiceTest.php` para las regresiones de transporte, parser y geometría. Cuando cambie la interpretación de una respuesta, revisa la compatibilidad de la caché antes de mezclar resultados viejos y nuevos. Para diagnosticar, privilegia el estado, el número de cajas y el tipo de evento. Mantén fuera de los logs la clave, las imágenes y los cuerpos crudos del proveedor.
