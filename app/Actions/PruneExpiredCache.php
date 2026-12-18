<?php

namespace App\Actions;

use Illuminate\Filesystem\Filesystem;
use Symfony\Component\Finder\SplFileInfo;

/**
 * O Laravel só apaga uma entrada vencida do cache em arquivo quando a mesma chave é lida de
 * novo. Sem isto, o hash da rede de quem acessou ficaria guardado além da janela do limite.
 */
final readonly class PruneExpiredCache
{
    /** O arquivo começa com o vencimento, em segundos, com dez dígitos. */
    private const int EXPIRATION_DIGITS = 10;

    /** Folga para não apagar um arquivo que está sendo regravado agora. */
    private const int GRACE_SECONDS = 60;

    public function __construct(private Filesystem $files) {}

    public function handle(): void
    {
        $directory = config()->string('cache.stores.file.path');

        if (! $this->files->isDirectory($directory)) {
            return;
        }

        foreach ($this->files->allFiles($directory) as $file) {
            if ($this->isExpired($file)) {
                $this->files->delete($file->getPathname());
            }
        }
    }

    private function isExpired(SplFileInfo $file): bool
    {
        $expiration = (string) @file_get_contents($file->getPathname(), length: self::EXPIRATION_DIGITS);

        return ctype_digit($expiration)
            && strlen($expiration) === self::EXPIRATION_DIGITS
            && (int) $expiration < now()->getTimestamp() - self::GRACE_SECONDS;
    }
}
