<?php

namespace App\Command;

use Doctrine\DBAL\Connection;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;

#[AsCommand('app:load-many', 'Adds 20,000 photos, all with a file that is in use.')]
final class LoadManyCommand
{
    public function __construct(private Connection $db, private string $projectDir)
    {
    }

    public function __invoke(): int
    {
        $this->db->transactional(function (): void {
            for ($i = 1; $i <= 20000; ++$i) {
                $this->db->insert('photo', ['file_name' => "many-$i.txt"]);
                touch($this->projectDir."/public/uploads/many-$i.txt", time() - 86400);
            }
        });

        return Command::SUCCESS;
    }
}
