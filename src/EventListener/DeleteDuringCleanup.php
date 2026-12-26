<?php

namespace App\EventListener;

use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\ORM\Events;

/**
 * Only makes the unlucky moment certain: with DELETE_DURING_CLEANUP=1, another process deletes photo 1
 * as soon as vich:cleanup has begun to read the photos.
 */
#[AsDoctrineListener(Events::postLoad)]
final class DeleteDuringCleanup
{
    private bool $done = false;

    public function __construct(private string $projectDir)
    {
    }

    public function postLoad(): void
    {
        if ($this->done || !getenv('DELETE_DURING_CLEANUP')) {
            return;
        }
        $this->done = true;
        putenv('DELETE_DURING_CLEANUP');
        passthru(escapeshellarg(PHP_BINARY).' '.escapeshellarg($this->projectDir.'/bin/console').' app:delete-photo 1', $code);
        if ($code) {
            throw new \RuntimeException('The photo could not be deleted.');
        }
    }
}
