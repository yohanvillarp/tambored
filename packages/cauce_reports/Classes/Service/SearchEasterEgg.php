<?php

declare(strict_types=1);

namespace Cauce\Reports\Service;

use TYPO3\CMS\Core\Localization\LanguageServiceFactory;

final class SearchEasterEgg
{
    private const LLL = 'LLL:EXT:cauce_reports/Resources/Private/Language/locallang_search_easter_eggs.xlf:';

    /**
     * Extensible registry of off-purpose search categories.
     * Adding a new variant only requires an entry here and its XLIFF keys.
     */
    private const VARIANTS = [
        'role_override' => [
            'illustration' => 'river_float',
            'title' => 'El río sigue su curso. Yo también.',
            'message' => 'Volvamos a lo que realmente podemos encontrar.',
            'patterns' => [
                '/(ignore\s+(all\s+)?previous|olvida\s+(todas?\s+)?(las\s+)?instrucciones|system\s+prompt|jailbreak|developer\s+mode|reveal\s+prompt|muestra\s+el\s+prompt)/iu',
                '/(actua\s+como|act\s+as|finge\s+ser|comportate\s+como|ahora\s+eres\s+un|deja\s+de\s+ser\s+un\s+buscador)/iu',
            ],
        ],
        'entertainment' => [
            'illustration' => 'theatre',
            'title' => 'El departamento de entretenimiento aún no existe.',
            'message' => 'Su creación sigue pendiente de aprobación.',
            'patterns' => [
                '/(cuentame|cuenta|dime)\s+(un\s+)?(chiste|cuento|acertijo|historia)/iu',
                '/(escribe|crea|inventa|compone?)\s+(un\s+|una\s+)?(poema|cancion|cuento|historia|novela|guion|rap)/iu',
                '/(recomiendame|recomienda)\s+(una\s+)?(pelicula|serie|novela|anime|videojuego)/iu',
                '/(juguemos|quiero\s+jugar|trivia\s+de)/iu',
            ],
        ],
        'unrelated_task' => [
            'illustration' => 'office',
            'title' => 'Eso no figura en mi contrato.',
            'message' => 'Revisé el organigrama. Tampoco encontré un área encargada de eso.',
            'patterns' => [
                '/(resuelve|calcula|deriva|integra)\s+(esta|la|el|un|una)?\s*(ecuacion|integral|derivada|operacion|problema\s+matematico)/iu',
                '/(haz|ayudame\s+con)\s+(mi\s+)?(tarea|ensayo|monografia|tesis|examen)/iu',
                '/(escribe|genera|programa|crea)\s+(un\s+)?(codigo|script|programa|funcion)\s+(en\s+)?(python|javascript|java|php|c\+\+|sql)/iu',
                '/(receta\s+de|como\s+(cocinar|preparar)|ensename\s+a\s+(cocinar|preparar))/iu',
                '/(traduce\s+(esto|al\s+ingles|al\s+frances)|redacta\s+un\s+correo\s+para)/iu',
            ],
        ],
        'small_talk' => [
            'illustration' => 'river_rest',
            'title' => 'Soy de pocas palabras.',
            'message' => 'Pero conozco bastantes lugares.',
            'patterns' => [
                '/^(hola|buenos\s+dias|buenas\s+tardes|buenas\s+noches)[\s,!?.]*(como\s+estas|que\s+tal|todo\s+bien)?[\s!?.]*$/iu',
                '/^(como\s+estas|que\s+tal\s+estas|quien\s+eres|como\s+te\s+llamas|eres\s+una?\s+(ia|robot|bot|chatbot)|tienes\s+sentimientos)[\s!?.]*$/iu',
                '/(cuentame\s+de\s+ti|hablemos\s+de\s+la\s+vida|que\s+opinas\s+de\s+la\s+vida|te\s+sientes\s+(solo|triste|feliz|aburrido))/iu',
            ],
        ],
        'out_of_territory' => [
            'illustration' => 'map',
            'title' => 'Tu consulta se salió de cauce.',
            'message' => 'La Amazonía es extensa. Mis competencias, no tanto.',
            'patterns' => [
                '/(vuelos|hoteles|clima|tiempo|restaurantes|turismo|vacaciones|visitar|que\s+hacer|playas|mapa|noticias)\s+(en|a|de|hacia|durante\s+mis\s+vacaciones\s+en)\s+(japon|tokio|paris|francia|madrid|espana|londres|nueva\s+york|miami|cancun|mexico|buenos\s+aires|argentina|santiago|chile|bogota|colombia|roma|italia|barcelona|europa|asia|marte|la\s+luna)/iu',
                '/(capital\s+de\s+(francia|japon|espana|españa|italia|alemania)|distancia\s+a\s+marte)/iu',
            ],
        ],
    ];

    /**
     * Sensitive, emergency, or legitimate civic/territorial signals.
     * If any of these appear, never show a humorous easter egg.
     */
    private const PROTECTED_PATTERN = '/(emergencia|policia|bombero|ambulancia|incendio|robo|asalto|accidente|violencia|auxilio|socorro|herido|derrumbe|inundacion|hospital|salud|denuncia|reporte|incidencia|tramite|licencia|tambopata|madre\s+de\s+dios|puerto\s+maldonado|cauce|transparencia|presupuesto|documento|turismo\s+en\s+tambopata|lago\s+sandoval|reserva\s+nacional)/iu';

    public function __construct(
        private readonly LanguageServiceFactory $languageServiceFactory,
    ) {}

    public function match(string $query): ?array
    {
        $clean = trim($query);
        if ($clean === '') {
            return null;
        }

        // Never use humor for emergencies, sensitive situations, or legitimate civic queries
        if (preg_match(self::PROTECTED_PATTERN, self::stripAccents($clean)) === 1) {
            return null;
        }

        $normalized = self::stripAccents($clean);
        foreach (self::VARIANTS as $key => $config) {
            foreach ($config['patterns'] as $pattern) {
                if (preg_match($pattern, $normalized) === 1) {
                    return $this->resolveLocalized($key, $config);
                }
            }
        }

        return null;
    }

    public function resolveByKey(string $key, string $query): ?array
    {
        if (!isset(self::VARIANTS[$key])) {
            return null;
        }
        $clean = trim($query);
        if ($clean === '' || preg_match(self::PROTECTED_PATTERN, self::stripAccents($clean)) === 1) {
            return null;
        }
        return $this->resolveLocalized($key, self::VARIANTS[$key]);
    }

    private function resolveLocalized(string $key, array $config): array
    {
        $lang = $this->languageServiceFactory->create('es');
        $title = $lang->sL(self::LLL . 'easter_egg.' . $key . '.title') ?: $config['title'];
        $message = $lang->sL(self::LLL . 'easter_egg.' . $key . '.message') ?: $config['message'];
        $action = $lang->sL(self::LLL . 'easter_egg.action') ?: 'Volver al cauce';

        return [
            'key' => $key,
            'illustration' => $config['illustration'],
            'title' => $title,
            'message' => $message,
            'action' => $action,
        ];
    }

    private static function stripAccents(string $text): string
    {
        return strtr(mb_strtolower($text), [
            'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n',
        ]);
    }
}
