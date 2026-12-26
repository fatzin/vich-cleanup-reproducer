<?php

namespace App\Command;

use App\Entity\Document;
use App\Entity\Photo;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Style\SymfonyStyle;
use Vich\UploaderBundle\Storage\StorageInterface;

#[AsCommand('app:check', 'Lists the rows whose file is gone.')]
final class CheckCommand
{
    public function __construct(private EntityManagerInterface $em, private StorageInterface $storage)
    {
    }

    public function __invoke(SymfonyStyle $io): int
    {
        $rows = 0;
        $lost = [];
        foreach ([Photo::class, Document::class] as $class) {
            foreach ($this->em->getRepository($class)->findAll() as $entity) {
                ++$rows;
                if (!is_file($this->storage->resolvePath($entity, 'file'))) {
                    $lost[] = $entity->fileName;
                }
            }
        }
        $io->writeln(sprintf('%d rows, %d without their file%s', $rows, count($lost), $lost ? ': '.implode(', ', $lost) : ''));

        return $lost ? 1 : 0;
    }
}
