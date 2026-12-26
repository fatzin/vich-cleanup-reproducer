<?php

namespace App\Command;

use App\Entity\Document;
use App\Entity\Photo;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Filesystem\Filesystem;
use Vich\UploaderBundle\FileAbstraction\ReplacingFile;

#[AsCommand('app:load', 'Starts again with an empty database, and uploads 4 photos and 4 documents.')]
final class LoadCommand
{
    public function __construct(private EntityManagerInterface $em, private string $projectDir)
    {
    }

    public function __invoke(): int
    {
        $files = new Filesystem();
        $files->remove([$this->projectDir.'/public', $this->projectDir.'/var/data.db']);

        // WAL, as is usual for SQLite on the web: one process can write while another one reads
        $this->em->getConnection()->executeStatement('PRAGMA journal_mode = WAL');
        (new SchemaTool($this->em))->createSchema($this->em->getMetadataFactory()->getAllMetadata());

        foreach ([Photo::class, Document::class] as $class) {
            for ($i = 1; $i <= 4; ++$i) {
                $name = strtolower(substr(strrchr($class, '\\'), 1))."-$i.txt";
                $files->dumpFile($upload = sys_get_temp_dir().'/'.$name, $name);
                $entity = new $class();
                $entity->file = new ReplacingFile($upload);
                $this->em->persist($entity);
            }
        }
        $this->em->flush();

        // vich:cleanup leaves files alone that are younger than one hour
        foreach (glob($this->projectDir.'/public/*/*') as $file) {
            touch($file, time() - 86400);
        }

        return 0;
    }
}
