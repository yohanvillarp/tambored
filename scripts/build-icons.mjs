/**
 * Compila un sprite SVG local y curado a partir de @phosphor-icons/core (Licencia MIT).
 * Solo empaqueta los iconos realmente definidos en el catálogo de Cauce.
 * Uso: node scripts/build-icons.mjs
 */
import fs from 'node:fs';
import path from 'node:path';

const ASSETS_ROOT = path.resolve('node_modules/@phosphor-icons/core/assets');
const OUTPUT_FILE = path.resolve(
  'packages/tambored_sitepackage/Resources/Public/Icons/cauce-sprite.svg'
);

/**
 * Catálogo semántico de iconos de Cauce:
 * clave semántica -> [peso Phosphor, nombre de icono Phosphor]
 */
const ICON_MANIFEST = {
  // 1. Identidad de los 7 portales (Duotone editorial)
  'portal-cauce': ['duotone', 'waves'],
  'portal-tambopata': ['duotone', 'buildings'],
  'portal-participa': ['duotone', 'map-pin-area'],
  'portal-transparencia': ['duotone', 'chart-bar'],
  'portal-servicios': ['duotone', 'clipboard-text'],
  'portal-turismo': ['duotone', 'compass'],
  'portal-ambiente': ['duotone', 'leaf'],

  // 2. Navbar, selector de portales y navegación
  'nav-portals': ['regular', 'squares-four'],
  'nav-menu': ['regular', 'list'],
  'nav-close': ['regular', 'x'],
  'nav-chevron-down': ['regular', 'caret-down'],
  'arrow-right': ['regular', 'arrow-right'],
  'arrow-up-right': ['regular', 'arrow-up-right'],
  'search': ['regular', 'magnifying-glass'],

  // 3. Formularios, reportes ciudadanos y categorías de incidencias
  'camera': ['regular', 'camera'],
  'upload': ['regular', 'upload-simple'],
  'cat-bache': ['duotone', 'road-horizon'],
  'cat-residuos': ['duotone', 'trash'],
  'cat-inundacion': ['duotone', 'cloud-rain'],
  'cat-alumbrado': ['duotone', 'lightbulb'],
  'cat-senalizacion': ['duotone', 'signpost'],
  'cat-espacio': ['duotone', 'park'],
  'cat-otro': ['duotone', 'chats-circle'],

  // 4. Inteligencia artificial, segmentación, documentos y voz
  'ai-sparkle': ['duotone', 'sparkle'],
  'ai-scan': ['duotone', 'scan'],
  'ai-layers': ['duotone', 'selection-all'],
  'doc-pdf': ['duotone', 'file-pdf'],
  'voice-mic': ['duotone', 'microphone'],

  // 5. Mapas, geolocalización y territorio
  'map-pin': ['regular', 'map-pin'],
  'map-trifold': ['duotone', 'map-trifold'],
  'crosshair': ['regular', 'crosshair'],
  'compare': ['regular', 'sliders-horizontal'],

  // 6. Turismo, ambiente, transparencia, servicios y boletín Tambopata
  'binoculars': ['duotone', 'binoculars'],
  'tree': ['duotone', 'tree'],
  'scales': ['duotone', 'scales'],
  'identification': ['duotone', 'identification-card'],
  'newspaper': ['duotone', 'newspaper'],
  'calendar': ['duotone', 'calendar-blank'],
  'megaphone': ['duotone', 'megaphone'],
  'storefront': ['duotone', 'storefront'],
  'route': ['duotone', 'path'],
  'horizon': ['duotone', 'sun-horizon'],

  // 7. Estados, notificaciones, accesibilidad y seguridad
  'status-ok': ['fill', 'check-circle'],
  'status-warn': ['fill', 'warning-circle'],
  'status-info': ['regular', 'info'],
  'status-clock': ['regular', 'clock'],
  'shield-check': ['duotone', 'shield-check'],
  'eye': ['regular', 'eye'],
};

function readSymbol(semanticId, [weight, phosphorName]) {
  const filename = weight === 'regular' ? `${phosphorName}.svg` : `${phosphorName}-${weight}.svg`;
  const filePath = path.join(ASSETS_ROOT, weight, filename);

  if (!fs.existsSync(filePath)) {
    throw new Error(`Icono no encontrado en @phosphor-icons/core: ${filePath}`);
  }

  const raw = fs.readFileSync(filePath, 'utf8');
  const innerMatch = raw.match(/<svg[^>]*>([\s\S]*?)<\/svg>/i);
  if (!innerMatch) {
    throw new Error(`No se pudo extraer el contenido SVG de ${filePath}`);
  }

  // Limpia el rect vacío opcional de 256x256 si existe y compacta espacios
  const inner = innerMatch[1]
    .replace(/<rect\s+width="256"\s+height="256"\s+fill="none"\s*\/?>/gi, '')
    .replace(/\s+/g, ' ')
    .trim();

  return `  <symbol id="ic-${semanticId}" viewBox="0 0 256 256">${inner}</symbol>`;
}

const symbols = Object.entries(ICON_MANIFEST).map(([id, spec]) => readSymbol(id, spec));
const sprite = [
  '<?xml version="1.0" encoding="UTF-8"?>',
  '<!-- Cauce Icon Sprite — Generado desde @phosphor-icons/core (Licencia MIT) -->',
  '<svg xmlns="http://www.w3.org/2000/svg" style="display:none">',
  ...symbols,
  '</svg>',
  '',
].join('\n');

fs.mkdirSync(path.dirname(OUTPUT_FILE), { recursive: true });
fs.writeFileSync(OUTPUT_FILE, sprite, 'utf8');
console.log(`Sprite generado: ${OUTPUT_FILE} (${symbols.length} iconos, ${(Buffer.byteLength(sprite) / 1024).toFixed(1)} KB)`);
