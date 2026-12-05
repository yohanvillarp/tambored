# Requisitos

Los requisitos describen el producto. El primer conjunto integrado es la primera entrega coherente, ordenada por dependencias. No es el límite de Cauce y una fecha de presentación no lo recorta.

## Decisiones confirmadas

- El pie y el aviso legal identifican a Cauce como empresa ficticia e independiente de las entidades gubernamentales. Los conjuntos de datos simulados se identifican donde se consultan.
- La inteligencia artificial apoya el proceso y no sustituye la confirmación humana.
- La clasificación del reporte por IA es una función central. La clasificación manual existe solo cuando el proveedor falla.
- SAM 3.1, el procesamiento documental, la transcripción de voz y las interfaces generativas forman parte de la visión. Se implementan cuando sus dependencias y una prueba verificable lo permiten. Antigravity sigue investigándolas.
- No se calculan dimensiones físicas ni profundidad de un daño sin datos suficientes para hacerlo.
- No se inventan requisitos legales de trámites.
- Las cifras públicas se calculan desde registros del sistema.
- El texto, las imágenes y los enlaces editoriales se administran en TYPO3. Fluid no es su almacén. El inventario está en [11-editorial-inventory.md](11-editorial-inventory.md).
- No se envían datos personales reales a un proveedor externo. Las pruebas con el proveedor usan datos ficticios.
- Las credenciales del proveedor de IA permanecen en el servidor.

## Propuesta — producto completo

### Portal Cauce

Presenta la identidad corporativa, los territorios, las líneas de actuación y los portales especializados. Tambopata es la implementación actual. Manu y Tahuamanu se anuncian como futuras.

### Portal institucional de Tambopata

Noticias, comunicados, información municipal, directorio, agenda, indicadores calculados, versiones accesibles y borradores de comunicados asistidos. Un editor revisa y publica.

### Participación ciudadana

Es el módulo protagonista: fotografía, propuesta de categoría y descripción, ubicación autorizada por la persona, confirmación, registro, moderación, mapa, estados, historial, derivación, posibles duplicados y comparación antes/después. La segmentación SAM 3.1 y la transcripción de voz forman parte del mismo módulo cuando una prueba con esta cuenta las confirme.

Categorías previstas del reporte urbano: bache, residuos, inundación, señalización, alumbrado y espacio público deteriorado.

### Transparencia

Documentos simulados, visualización del original, extracción con referencias al documento, presupuestos e indicadores, vínculo con intervenciones y reportes, y comparación documental. La extracción entra cuando el cliente de IA ya guarda una respuesta estructurada y verificable.

### Servicios

Catálogo de trámites mantenido en TYPO3, búsqueda por intención, formularios adaptativos, dictado y revisión documental. Los requisitos mostrados salen de registros editados, no de texto generado. La interfaz generativa se apoya en ese catálogo.

### Turismo

Atractivos administrados en TYPO3, recomendaciones a partir de esos registros, itinerarios, traducción, accesibilidad, seguridad y turismo responsable.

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

## Primer conjunto integrado

Es la primera entrega porque cada paso deja un registro que el siguiente puede usar. Los otros portales y las demás capacidades siguen en el producto.

1. Aclaración legal discreta y señalización de los datos simulados.
2. Configuración de sitios reproducible y semilla idempotente. Ya está en local.
3. Un modelo de reporte compartido por participación y ambiente.
4. Cliente de IA con esquema, límites y respuesta degradada.
5. Alta de un reporte con fotografía, propuesta de categoría, confirmación humana y ubicación consentida.
6. Moderación, mapa público, estados e historial.
7. Intervención con evidencia posterior.
8. Indicador de transparencia calculado desde esos registros.
9. Borrador de comunicado revisado y publicado por un editor.

La clasificación manual cubre el fallo del proveedor. Un chatbot convencional no forma parte del producto. Los workspaces editoriales que ya existen se conservan y se usan cuando el flujo de publicación lo necesite. Azure sigue exigiendo autorización antes de crear o cambiar infraestructura.

## Hallazgos verificados que condicionan el alcance

- Hoy no hay reportes, documentos de transparencia, trámites ni atractivos turísticos en la base. Hay textos de demostración de TamboRed y el árbol del tema Camino. Véase [research/current-state-audit.md](research/current-state-audit.md).
- No hay extensión de IA ni clave configurada en el repositorio. Las capacidades de Meta Model API citadas en [03-architecture.md](03-architecture.md) están documentadas por el proveedor y no están verificadas en esta cuenta.

## Dependencias pendientes

- Una prueba autorizada con Meta Model API, usando una imagen ficticia, antes de conectar el análisis al formulario.
- Región, tamaño de VM, créditos, DNS y certificado antes de crear la infraestructura en Azure.

## Riesgos

- Un formulario público de fotografías puede recibir imágenes de personas o viviendas. Aunque el caso sea ficticio, el diseño debe pedir datos simulados, evitar publicar la imagen antes de la moderación y no mandar al proveedor más contexto del necesario.
- Un indicador «generado» por el modelo rompería la regla de trazabilidad. El indicador se implementa en PHP a partir de las filas.

## Preguntas abiertas

- ¿El mapa debe aceptar un punto elegido por la persona además de la geolocalización del navegador?
- ¿Qué departamentos ficticios reciben los reportes: obras, limpieza, medio ambiente y otro cerrado, o hace falta el directorio completo?
- ¿El comunicado vive en el árbol de Tambopata (PID 9) o en un tipo de contenido propio?
