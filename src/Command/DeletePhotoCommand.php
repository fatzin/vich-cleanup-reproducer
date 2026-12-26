<?php

namespace App\Command;

use App\Entity\Photo;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;

#[AsCommand('app:delete-photo', 'Deletes one photo, as a request of a user would.')]
final class DeletePhotoCommand
{
    public function __construct(private EntityManagerInterface $em)
    {
    }

    public function __invoke(#[Argument] int $id): int
    {
        $this->em->remove($this->em->find(Photo::class, $id));
        $this->em->flush();

        return 0;
    }
}
