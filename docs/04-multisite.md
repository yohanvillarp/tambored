# Multisitio

Una instalación, un árbol de páginas por portal, una configuración en `config/sites/<identificador>/config.yaml`.

## Implementado

El 3 de diciembre de 2026, con `TYPO3_CONTEXT=Development/Local`, `site:list` muestra los siete sitios en sus URL de DDEV y `site:validate` los da por válidos. Cada `config.yaml` guarda la URL de `nikelyh.com` en `base` y la de DDEV en `baseVariants`.

| Sitio | Root PID | Comprobación HTTPS |
|---|---|---|
| `cauce` | 200 | 200 en `/` y `/la-plataforma` |
| `tambopata` | 9 | 200 en `/` y `/gestion-ambiental` |
| `participa` | 210 | 200 en `/` y `/mapa` |
| `transparencia` | 220 | 200 en `/indicadores` |
| `servicios` | 230 | 200 en `/catalogo` |
| `turismo` | 240 | 200 en `/atractivos` |
| `ambiente` | 13 | 200 en `/` y `/publicaciones` |

`https://tambored.ddev.site/`, `/portal-ambiental/` y `/camino/` responden «No site configuration found». El login sigue en `https://cauce.ddev.site/typo3/` y en `https://tambored.ddev.site/typo3/`. El árbol de Camino, PID 1, permanece en la base sin sitio. Los uids 200–241 y el centinela borrado 299 los reserva `tambored:sites:ensure`. La segunda ejecución dejó 21 páginas sin cambios.

Los apartados siguientes conservan la evidencia anterior a ese cambio.

## Decisiones confirmadas

Los hostnames locales ya están en `.ddev/config.yaml` (`additional_hostnames`) y en el certificado. No se vuelve a configurar DDEV para repetir esa lista.

| Portal | Identificador propuesto | Desarrollo | Producción |
|---|---|---|---|
| Cauce | `cauce` | `https://cauce.ddev.site/` | `https://cauce.nikelyh.com/` |
| Institucional Tambopata | `tambopata` | `https://tambopata.cauce.ddev.site/` | `https://tambopata.cauce.nikelyh.com/` |
| Participación | `participa` | `https://participa.cauce.ddev.site/` | `https://participa.cauce.nikelyh.com/` |
| Transparencia | `transparencia` | `https://transparencia.cauce.ddev.site/` | `https://transparencia.cauce.nikelyh.com/` |
| Servicios | `servicios` | `https://servicios.cauce.ddev.site/` | `https://servicios.cauce.nikelyh.com/` |
| Turismo | `turismo` | `https://turismo.cauce.ddev.site/` | `https://turismo.cauce.nikelyh.com/` |
| Medio ambiente | `ambiente` | `https://ambiente.cauce.ddev.site/` | `https://ambiente.cauce.nikelyh.com/` |

El identificador DDEV del proyecto sigue siendo `tambored`, así que `https://tambored.ddev.site/` continúa existiendo como hostname técnico aunque deje de ser la base pública de un sitio.

## Hallazgos verificados

Comprobado el 3 de diciembre de 2026 con `ddev exec php vendor/bin/typo3 site:list`, `site:show tambored`, `site:validate` y solicitudes HTTPS.

| Sitio | Root PID | Base efectiva | Resultado |
|---|---|---|---|
| `tambored` | 9 | `https://tambored.ddev.site/` | 200. Portada, menú y pie de prototipo. |
| `ambiental` | 13 | `https://tambored.ddev.site/portal-ambiental/` | 200. |
| `camino` | 1 | `/camino/` | La configuración es válida, pero `https://tambored.ddev.site/camino/` responde «The requested page does not exist», igual que una ruta inventada del mismo host. |

`site:validate` devuelve «All 3 sites are valid». El 404 de Camino no es un YAML inválido. La base absoluta de `tambored` cubre todo ese host, incluida la ruta `/camino/`. TYPO3 elige ese sitio y no encuentra una página con ese slug. Las páginas de Camino siguen en la base, bajo el PID 1.

Los siete hosts `*.cauce.ddev.site` responden HTTPS con verificación correcta y el título «Page Not Found». El cuerpo leído de `https://cauce.ddev.site/` dice «No site configuration found». El certificado mkcert incluye en el SAN `tambored.ddev.site` y los siete hosts de Cauce. No hay ninguna base de sitio para esos hosts.

El cambio local no confirmado de `config/sites/tambored/config.yaml` y `config/sites/ambiental/config.yaml` pasó las bases de `http://` a `https://`. Con eso, el 404 que producía entrar por HTTPS a una base escrita en HTTP ya no se reproduce en esos dos sitios. El cambio todavía no está en el commit `1caf86f`.

No hay `baseVariants` en ningún sitio. No hay `errorHandling` ni `routes`.

### Contexto de aplicación

TYPO3 usa `Production` cuando `TYPO3_CONTEXT` no está definida, según [Application context](https://docs.typo3.org/m/typo3/reference-coreapi/14.3/en-us/Administration/SystemSettings/ApplicationContext/Index.html).

En este contenedor:

- `printenv TYPO3_CONTEXT` no encuentra la variable.
- `ddev exec php vendor/bin/typo3 --version` imprime `Application Context: Production`.
- `.ddev/nginx_full/nginx-site.conf` no inyecta `TYPO3_CONTEXT`.
- No existe `.ddev/docker-compose.context.yaml`.
- `clear_env = no` en el pool PHP-FPM, así que el proceso web hereda el entorno del contenedor, donde la variable tampoco está.

CLI y web quedan en `Production`. [Getting Started 14.3](https://docs.typo3.org/m/typo3/tutorial-getting-started/14.3/en-us/Installation/ApplicationContext.html) recomienda `Development/Local` en DDEV mediante `.ddev/docker-compose.context.yaml`. Esa es la vía propuesta, no un valor distinto inventado para este proyecto.

Las condiciones de `baseVariants` se evalúan al construir el sitio y no pueden usar funciones que dependan de la petición, como `ip(devIp)`. Desde 14.3 la configuración de sitio se cachea, pero las expresiones de variantes se siguen evaluando por petición ([changelog #110358](https://docs.typo3.org/c/typo3/cms-core/main/en-us/Changelog/14.3.x/Important-110358-SiteConfigurationCachesResolvedSiteData.html)).

### Árboles que ya existen

Páginas no borradas, leídas con `ddev mysql`:

- PID 1, Camino, `is_siteroot = 1`, con páginas de demostración en inglés y el folder de pie. Layouts `pagets__Camino*`.
- PID 9, TamboRed, `is_siteroot = 0`, aunque es `rootPageId` del sitio `tambored` y el frontend funciona. Hijas: Gestión Ambiental, Desarrollo Social y Seguridad Ciudadana. Layout de portada `pagets__Home` y siguiente nivel `pagets__default`.
- PID 13, TamboRed Ambiental, `is_siteroot = 1`. Hijas: Publicaciones y Programas ambientales.

Hay una página 8, también titulada TamboRed, con `deleted = 1`. No está publicada.

## Propuesta

1. Fijar `TYPO3_CONTEXT=Development/Local` en web y CLI, y volver a comprobar ambos antes de confiar en las variantes.
2. Poner la URL de producción en `base` y la URL de DDEV en un `baseVariant` condicionado a `applicationContext == "Development/Local"`. Si el contexto local siguiera en `Production`, el sitio generaría enlaces de `nikelyh.com` dentro de DDEV.
3. Un host por portal. Se abandona la ruta `/portal-ambiental/` como forma de separar sitios.
4. Reutilizar el árbol 9 para Tambopata institucional y el árbol 13 para ambiente, porque ya tienen textos en español y el aviso académico. Crear raíces nuevas para Cauce, participación, transparencia, servicios y turismo.
5. Marcar la página 9 como raíz de sitio cuando se edite ese árbol. Hoy el flag no coincide con `rootPageId`.
6. Quitar Camino del enrutado público sin borrar todavía sus páginas ni desinstalar el paquete. Hace falta una base que no compita con los hosts de Cauce, o retirar el archivo de sitio. Las fotos de `public/fileadmin/camino/` son material del tema, no fotografías de Madre de Dios.
7. Compartir el set del site package entre los portales de Cauce. Camino conserva `typo3/theme-camino` solo mientras su sitio siga existiendo.
8. El idioma de Cauce es español, `es_PE.UTF-8`, como ya usan `tambored` y `ambiental`. Camino está en `en-US` y no se toma como idioma del producto.

Ejemplo de forma, no aplicado:

```yaml
base: 'https://cauce.nikelyh.com/'
baseVariants:
  -
    base: 'https://cauce.ddev.site/'
    condition: 'applicationContext == "Development/Local"'
rootPageId: 0
dependencies:
  - tambored/sitepackage
```

`rootPageId: 0` es un marcador. El identificador real se crea en la fase siguiente, con un mecanismo repetible.

En producción, HTTP redirige a HTTPS. En DDEV ambos puertos responden y `http://cauce.ddev.site/` no redirige; hoy devuelve el mismo 404 de sitio no encontrado. Eso es aceptable en local y no lo es en el servidor público.

Un certificado `*.nikelyh.com` no cubre `tambopata.cauce.nikelyh.com`. Hace falta un nombre explícito o un comodín `*.cauce.nikelyh.com`.

## Dependencias pendientes

- Aprobación para dejar de publicar los sitios por ruta bajo `tambored.ddev.site`.
- Decisión sobre si Camino se conserva como sitio interno o se retira su `config.yaml` en un cambio posterior.
- DNS y certificado de los siete nombres de producción.

## Riesgos

- Editar las bases antes de cambiar el contexto hace que la instalación local apunte a producción.
- Dos sitios con base de host completo sobre el mismo hostname repetirán el problema de Camino: el más amplio se queda con las rutas del otro.
- La página 9 puede seguir funcionando con `is_siteroot = 0`, pero conviene alinearla antes de dar por cerrada la conformidad del sitio.

## Preguntas abiertas

- ¿El hostname `tambored.ddev.site` debe quedar sin sitio, o redirigir a `cauce.ddev.site` durante la transición?
- ¿Los identificadores de sitio nuevos sustituyen a `tambored` y `ambiental`, o se conservan esos nombres de archivo y solo cambia la base?
