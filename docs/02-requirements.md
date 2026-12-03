# Requisitos

Los requisitos funcionales completos describen el producto. El alcance del lunes es un subconjunto. Lo que no está en ese subconjunto no se implementa antes de la presentación salvo aprobación explícita.

## Decisiones confirmadas

- Un ciudadano debe poder entender que el sitio es un prototipo académico independiente.
- La inteligencia artificial apoya el proceso y no sustituye la confirmación humana.
- La clasificación del reporte por IA es una función central. La clasificación manual existe solo cuando el proveedor falla.
- SAM 3.1, la transcripción de voz y el análisis de PDF no forman parte de esta fase de sitios, y tampoco se descartan. Antigravity los investiga antes de decidir cuáles entran.
- No se calculan dimensiones físicas ni profundidad de un daño sin datos suficientes para hacerlo.
- No se inventan requisitos legales de trámites.
- Las cifras públicas se calculan desde registros del sistema.
- No se envían datos personales reales a un proveedor externo. El prototipo usa datos ficticios.
- Las credenciales del proveedor de IA permanecen en el servidor.

## Propuesta — producto completo

### Portal Cauce

Presenta la plataforma, los territorios y los servicios. Tambopata es la implementación actual. Manu y Tahuamanu se anuncian como futuras.

### Portal institucional de Tambopata

Noticias, comunicados, información municipal, directorio, agenda, indicadores calculados, versiones accesibles y borradores de comunicados asistidos. Un editor revisa y publica.

### Participación ciudadana

Es el módulo protagonista: fotografía, propuesta de categoría y descripción, ubicación autorizada por la persona, confirmación, registro, moderación, mapa, estados, historial, derivación, posibles duplicados y comparación antes/después. La segmentación SAM 3.1 y la transcripción de voz solo entran si una prueba verifica que están disponibles.

Categorías previstas del reporte urbano: bache, residuos, inundación, señalización, alumbrado y espacio público deteriorado.

### Transparencia

Documentos simulados, visualización del original, extracción con referencias al documento, presupuestos e indicadores, y vínculo con intervenciones y reportes. La comparación documental queda fuera del mínimo del lunes.

### Servicios

Catálogo de trámites mantenido en TYPO3. La búsqueda por intención, los formularios adaptativos, el dictado y la revisión documental son ampliaciones. Los requisitos mostrados salen de registros editados, no de texto generado.

### Turismo

Atractivos administrados en TYPO3. Itinerarios, traducción y postales generadas son ampliaciones.

### Medio ambiente

Información, mapa e indicadores ambientales. Los reportes de residuos usan el mismo modelo que participación, distinguidos por ámbito, no por una segunda tabla.

### Flujo que debe poder contarse de principio a fin

1. Una persona fotografía un bache.
2. El sistema propone categoría, descripción y área responsable.
3. La persona corrige y confirma, incluida la ubicación.
4. El reporte queda registrado.
5. Tras la moderación aparece en el mapa público.
6. Un funcionario lo revisa en el backend.
7. Se registra una intervención y se comparan las evidencias.
8. El indicador de transparencia cambia porque cambió el registro.
9. Se prepara un borrador de comunicado.
10. Un editor lo publica en el portal institucional.

Si el proveedor de IA no responde, los pasos 2 y 9 siguen siendo posibles: la persona o el editor completan la propuesta a mano. El registro, el mapa y el indicador no dependen del modelo.

## Propuesta — alcance que sí cabe antes del lunes 7

Entra:

- Aviso visible de prototipo académico en todos los portales publicados.
- Cuatro superficies utilizables: Cauce, Tambopata institucional, participación y transparencia.
- Un reporte con fotografía, categoría confirmada, ubicación consentida, estado y moderación.
- Mapa público con los reportes ya moderados.
- Una intervención con evidencia posterior y un indicador calculado desde esos registros.
- Un comunicado institucional publicado por un editor. El borrador asistido aparece solo si hay una prueba previa y autorizada del proveedor.
- Servicios, turismo y ambiente como páginas que explican el alcance y no prometen trámites, itinerarios ni clasificadores que no existen.
- Configuración de sitios reproducible para desarrollo y producción.
- Una semilla idempotente de páginas que no borre contenido ya existente.

No entra antes del lunes:

- SAM 3.1, vídeo, postales, dictado, búsqueda semántica de trámites y comparación libre de PDF.
- Siete productos con modelos de datos distintos.
- Chatbot.
- Workspaces como requisito del recorrido, mientras el estado del reporte y los permisos de editor cubran la revisión humana. Los workspaces ya existentes se conservan.
- Acceso o cambios en Azure. El despliegue queda diseñado y no aplicado, hasta nueva autorización. Esto pone en riesgo la URL pública del lunes si la infraestructura no se decide en paralelo.

## Hallazgos verificados que condicionan el alcance

- Hoy no hay reportes, documentos de transparencia, trámites ni atractivos turísticos en la base. Hay textos de demostración de TamboRed y el árbol del tema Camino. Véase [research/current-state-audit.md](research/current-state-audit.md).
- No hay extensión de IA ni clave configurada en el repositorio. Las capacidades de Meta Model API citadas en [03-architecture.md](03-architecture.md) están documentadas por el proveedor y no están verificadas en esta cuenta.

## Dependencias pendientes

- Confirmación de que el recorte del lunes es aceptable para la presentación.
- Una prueba autorizada con Meta Model API, usando una imagen ficticia, antes de conectar el análisis al formulario.
- Región, tamaño de VM, créditos, DNS y certificado de Azure si la demo debe ser pública el lunes.

## Riesgos

- Un formulario público de fotografías puede recibir imágenes de personas o viviendas. Aunque el caso sea ficticio, el diseño debe pedir datos simulados, evitar publicar la imagen antes de la moderación y no mandar al proveedor más contexto del necesario.
- Un indicador «generado» por el modelo rompería la regla de trazabilidad. El indicador se implementa en PHP a partir de las filas.

## Preguntas abiertas

- ¿El mapa del lunes puede usar coordenadas elegidas en el mapa, además de la geolocalización del navegador?
- ¿Qué departamentos ficticios reciben los reportes: obras, limpieza, medio ambiente y otro cerrado, o hace falta el directorio completo?
- ¿El comunicado del lunes se publica en el árbol que hoy es TamboRed (PID 9) o en un árbol nuevo?
