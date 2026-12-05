<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class VerifierLangues extends Command
{
    protected $signature = 'lang:verifier';
    protected $description = 'Vérifie la cohérence des traductions françaises, anglaises, allemandes, espagnoles et chinoises.';

    public function handle(): int
    {
        $locales = ['fr', 'en', 'de', 'es', 'zh'];
        $failed = false;
        $translations = [];
        $frameworkFiles = ['auth.php', 'pagination.php', 'passwords.php', 'validation.php'];

        foreach ($locales as $locale) {
            $path = lang_path($locale . '.json');
            if (!is_file($path)) {
                $this->error("Fichier manquant : {$path}");
                $failed = true;
                continue;
            }
            $json = json_decode(file_get_contents($path), true);
            if (!is_array($json)) {
                $this->error("JSON invalide : {$path}");
                $failed = true;
                continue;
            }
            $translations[$locale] = $json;
        }

        if (!isset($translations['fr'])) {
            return 1;
        }

        foreach ($locales as $locale) {
            foreach ($frameworkFiles as $frameworkFile) {
                $path = lang_path($locale . '/' . $frameworkFile);
                if (!is_file($path)) {
                    $this->error("Fichier framework manquant : {$path}");
                    $failed = true;
                }
            }
        }

        foreach (array_keys($translations['fr']) as $key) {
            foreach (['en', 'de', 'es', 'zh'] as $locale) {
                if (!array_key_exists($key, $translations[$locale] ?? [])) {
                    $this->error("Clé absente de {$locale}.json : {$key}");
                    $failed = true;
                } elseif (trim((string) $translations[$locale][$key]) === '') {
                    $this->error("Valeur vide dans {$locale}.json : {$key}");
                    $failed = true;
                } elseif ($locale !== 'fr' && $translations[$locale][$key] === $translations['fr'][$key]) {
                    $this->warn("Traduction suspecte (identique au français) dans {$locale}.json : {$key}");
                }
            }
        }

        $roots = [app_path(), resource_path('views'), resource_path('js')];
        $patterns = ['/\\b(?:alert|toast)\\(\\s*[\'"][A-Za-zÀ-ÿ]/'];
        $staticKeys = [];

        foreach ($roots as $root) {
            $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root));
            foreach ($iterator as $file) {
                if (!$file->isFile()) continue;
                $extension = $file->getExtension();
                if (!in_array($extension, ['php', 'js', 'blade.php'], true)) continue;
                $content = file_get_contents($file->getPathname());
                foreach ($patterns as $pattern) {
                    if (preg_match($pattern, $content)) {
                        $this->warn("Texte potentiellement codé en dur : " . $file->getPathname());
                        $failed = true;
                        break;
                    }
                }

                preg_match_all('/__\(\s*\'((?:\\\\.|[^\'])*)\'/', $content, $singleMatches);
                preg_match_all('/__\(\s*"((?:\\\\.|[^"])*)"/', $content, $doubleMatches);

                foreach (array_merge($singleMatches[1], $doubleMatches[1]) as $key) {
                    $key = stripcslashes($key);
                    $staticKeys[$key] = true;
                }
            }
        }

        foreach (array_keys($staticKeys) as $key) {
            if (!array_key_exists($key, $translations['fr'])) {
                $this->error("Clé __() absente de fr.json : {$key}");
                $failed = true;
            }
            foreach (['en', 'de', 'es', 'zh'] as $locale) {
                if (!array_key_exists($key, $translations[$locale] ?? [])) {
                    $this->error("Clé __() absente de {$locale}.json : {$key}");
                    $failed = true;
                }
            }
        }

        $this->info('Vérification terminée : ' . ($failed ? 'anomalies détectées.' : 'aucune anomalie.'));
        return $failed ? 1 : 0;
    }
}
