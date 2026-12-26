<?php

namespace App\Command;

use App\Entity\Photo;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;

#[AsCommand('app:delete-photos', 'Deletes one random photo about every 20 ms until it is stopped, as users would on a busy site.')]
final class DeletePhotosCommand
{
    public function __construct(private EntityManagerInterface $em)
    {
    }

    public function __invoke(): never
    {
        while (true) {
            if ($photo = $this->em->find(Photo::class, random_int(1, 20000))) {
                $this->em->remove($photo);
                $this->em->flush();
            }
            $this->em->clear();
            usleep(20000);
        }
    }
}
