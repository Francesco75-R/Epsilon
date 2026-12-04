<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;
use Throwable;

class LintViews extends Command
{
    protected $signature = 'views:lint';

    protected $description = 'Vérifie la syntaxe PHP de toutes les vues Blade compilées';

    public function handle(): int
    {
        $compiler = app('blade.compiler');
        $total = 0;
        $bad = 0;

        foreach (File::allFiles(resource_path('views')) as $file) {
            if (! str_ends_with($file->getFilename(), '.blade.php')) {
                continue;
            }

            $total++;
            $path = $file->getPathname();

            try {
                $php = $compiler->compileString(File::get($path));
            } catch (Throwable $e) {
                $bad++;
                $this->error($path);
                $this->line('  Compilation Blade impossible : ' . $e->getMessage());
                continue;
            }

            $tmp = tempnam(sys_get_temp_dir(), 'blade');
            file_put_contents($tmp, $php);

            $process = new Process([PHP_BINARY, '-l', $tmp]);
            $process->run();
            @unlink($tmp);

            if (! $process->isSuccessful()) {
                $bad++;
                $this->error($path);
                $message = trim($process->getOutput() . ' ' . $process->getErrorOutput());
                $this->line('  ' . $message);

                if (preg_match('/on line (\d+)/', $message, $m)) {
                    $lines = explode("\n", $php);
                    $n = (int) $m[1];
                    for ($i = max(1, $n - 2); $i <= min(count($lines), $n + 2); $i++) {
                        $this->line('    ' . ($i === $n ? '>> ' : '   ') . $i . ': ' . rtrim($lines[$i - 1]));
                    }
                }
            }
        }

        if ($bad > 0) {
            $this->error("ERREURS : $bad vue(s) en erreur sur $total.");
            return self::FAILURE;
        }

        $this->info("OK : $total vues vérifiées, aucune erreur de syntaxe.");
        return self::SUCCESS;
    }
}
