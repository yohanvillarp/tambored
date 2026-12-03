# TamboRed — Arquitectura del sistema

> Documento histórico del prototipo TamboRed. Se conserva porque describe decisiones que siguen vigentes: TYPO3 como CMS, no modificar el núcleo y no presentarse como un portal gubernamental.
> El contexto actual del producto Cauce está en [docs/01-project-overview.md](01-project-overview.md), [docs/03-architecture.md](03-architecture.md) y [AGENTS.md](../AGENTS.md).



## 1. Descripción

TamboRed es una plataforma multisitio para la gestión,
publicación y consulta de información institucional.

Se desarrolla como un prototipo académico independiente,
tomando como referencia la estructura de un gobierno local.

## 2. Arquitectura

Se utilizará un monolito modular basado en TYPO3 CMS 14,
con posibilidad de incorporar servicios independientes.

TYPO3 será responsable de:
- Gestión multisitio.
- Usuarios y permisos editoriales.
- Publicaciones y Workspaces.
- Gestión documental.
- Configuración de contenido institucional.

## 3. Módulos

### tambored_sitepackage
Identidad visual, plantillas Fluid, recursos frontend
y Site Sets compartidos.

### tambored_core (futuro)
Funcionalidades y servicios compartidos.
Solo se implementará cuando exista lógica común real.

### tambored_projects (futuro)
Gestión estructurada de programas y proyectos.

### tambored_events (futuro)
Gestión de campañas, eventos y actividades.

## 4. Tecnologías

- CMS: TYPO3 14
- Backend: PHP, con Extbase cuando corresponda
- Base de datos CMS: MariaDB
- Frontend: Fluid, CSS y TypeScript
- Componentes interactivos: React, si se justifica
- Servicios externos: NestJS o Python, si se requieren
- Desarrollo local: DDEV y Docker
- Versionado: Git

## 5. Principios

1. No modificar el núcleo de TYPO3.
2. Priorizar funcionalidades nativas del CMS.
3. Separar la presentación de la lógica de negocio.
4. Desarrollar extensiones independientes cuando
   exista una responsabilidad funcional clara.
5. Evitar microservicios innecesarios.
6. No publicar credenciales ni datos sensibles.
7. Mantener separados los datos de prueba y los reales.
8. Diseñar funcionalidades reutilizables entre sitios.

## 6. Alcance inicial

- Portal central de demostración.
- Tres espacios temáticos institucionales.
- Usuarios con permisos editoriales diferenciados.
- Flujo de creación, revisión y publicación.
- Gestión de noticias, eventos y documentos.

## 7. Evolución

- Gestión de proyectos institucionales.
- Visualización geográfica de proyectos.
- Herramientas editoriales asistidas por IA.
- Integración con sistemas externos autorizados.

## 8. Restricciones

TamboRed no es un portal gubernamental oficial.
Toda integración institucional requerirá autorización.
No sustituirá los servicios oficiales de Gob.pe.
