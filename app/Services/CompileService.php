<?php

namespace JustSite\Services;

use HTMLPurifier;
use HTMLPurifier_Config;
use JustSite\Exceptions\HttpException;
use LightnCandy\LightnCandy;

class CompileService
{
    private HTMLPurifier $purifier;
    private array $partialsCache = [];

    public function __construct()
    {
        $config = HTMLPurifier_Config::createDefault();
        $config->set('Core.EscapeInvalidTags', true);
        $config->set('Cache.SerializerPath', sys_get_temp_dir());
        $config->set('Attr.EnableID', true);
        $config->set('HTML.SafeIframe', true);
        $config->set('HTML.Allowed', null); // allow default HTML
        $config->set('CSS.AllowTricky', true);
        $config->set('URI.AllowedSchemes', [
            'http' => true,
            'https' => true,
            'mailto' => true,
            'data' => true,
        ]);
        $config->set('Attr.AllowedFrameTargets', ['_blank']);
        $config->set('HTML.Trusted', true);
        $config->set('AutoFormat.RemoveEmpty', false);
        $config->set('HTML.DefinitionID', 'justsite');
        $config->set('HTML.DefinitionRev', 3);
        if ($def = $config->maybeGetRawHTMLDefinition()) {
            $textAttr = new \HTMLPurifier_AttrDef_Text();
            $def->info_global_attr['data-*'] = $textAttr;
            $def->info_global_attr['aria-*'] = $textAttr;
            $def->info_global_attr['role'] = $textAttr;
            $def->info_global_attr['style'] = $textAttr;
        }

        $this->purifier = new HTMLPurifier($config);
    }

    public function compile(string $componentId, array $json, string $hbs, array $options = []): array
    {
        if (!class_exists(LightnCandy::class)) {
            throw HttpException::badRequest('LightnCandy dependency is missing. Run composer install.');
        }

        $partials = $this->loadPartials();
        $flags = LightnCandy::FLAG_HANDLEBARSJS |
            LightnCandy::FLAG_NAMEDARG |
            LightnCandy::FLAG_SPVARS |
            LightnCandy::FLAG_RUNTIMEPARTIAL |
            LightnCandy::FLAG_ADVARNAME |
            LightnCandy::FLAG_EXTHELPER;

        try {
            $phpStr = LightnCandy::compile($hbs, [
                'flags' => $flags,
                'partials' => $partials,
                'helpers' => $this->helpers(),
            ]);
        } catch (\Throwable $e) {
            throw HttpException::unprocessable('Template compilation failed', ['error' => $e->getMessage()]);
        }

        $renderer = LightnCandy::prepare($phpStr);
        try {
            $html = $renderer($json);
        } catch (\Throwable $e) {
            throw HttpException::unprocessable('Template render failed', ['error' => $e->getMessage()]);
        }

        $sanitize = $options['sanitize'] ?? true;
        if ($sanitize) {
            $html = $this->purifier->purify($html);
        }

        $warnings = $this->warnings($html);

        return [
            'component' => $componentId,
            'html' => $html,
            'warnings' => $warnings,
        ];
    }

    private function loadPartials(): array
    {
        if ($this->partialsCache) {
            return $this->partialsCache;
        }
        $partialsDir = dirname(__DIR__, 2) . '/storage/templates/partials';
        if (!is_dir($partialsDir)) {
            return $this->partialsCache = [];
        }
        $partials = [];
        $files = glob($partialsDir . '/*.hbs');
        foreach ($files as $file) {
            $partials[basename($file, '.hbs')] = file_get_contents($file);
        }
        return $this->partialsCache = $partials;
    }

    private function helpers(): array
    {
        return [
            'uppercase' => function ($value) {
                return strtoupper((string) $value);
            },
            'lowercase' => function ($value) {
                return strtolower((string) $value);
            },
            'when' => function ($left, $operator, $right, $options) {
                $operators = [
                    '==' => fn($a, $b) => $a == $b,
                    '===' => fn($a, $b) => $a === $b,
                    '!=' => fn($a, $b) => $a != $b,
                    '!==' => fn($a, $b) => $a !== $b,
                    '>' => fn($a, $b) => $a > $b,
                    '>=' => fn($a, $b) => $a >= $b,
                    '<' => fn($a, $b) => $a < $b,
                    '<=' => fn($a, $b) => $a <= $b,
                ];
                $compare = $operators[$operator] ?? null;
                if ($compare && $compare($left, $right)) {
                    return $options['fn']();
                }
                return $options['inverse']();
            },
        ];
    }

    private function warnings(string $html): array
    {
        $warnings = [];
        if (preg_match_all('/<img[^>]*>/i', $html, $images)) {
            foreach ($images[0] as $img) {
                if (!preg_match('/alt="[^"]*"/i', $img)) {
                    $warnings[] = 'Image tag missing alt text.';
                    break;
                }
            }
        }
        if (preg_match_all('/<a[^>]*target="_blank"[^>]*>/i', $html, $links)) {
            foreach ($links[0] as $anchor) {
                if (!preg_match('/rel="[^"]*noopener[^"]*"/i', $anchor)) {
                    $warnings[] = 'Links with target="_blank" should include rel="noopener".';
                    break;
                }
            }
        }
        return array_values(array_unique($warnings));
    }
}
