<?php

use App\Entity\Document;
use App\Entity\Photo;
use TlaPhp\Php\App;
use TlaPhp\Php\Attribute\AtEnd;
use TlaPhp\Php\Attribute\Process;
use TlaPhp\Php\Attribute\Scenario;
use TlaPhp\Php\Model;
use TlaPhp\Php\Rows;

/**
 * The real vich:cleanup command, with a photo and a document in the same directory.
 */
#[Scenario(serial: false)]
final class SharedDirectoryScenario
{
    private const string UPLOADS = __DIR__.'/../public/uploads/';

    public function setUp(): void
    {
        mkdir(self::UPLOADS, 0777, true);
        foreach ([Photo::class => 'photo.txt', Document::class => 'document.txt'] as $class => $name) {
            Rows::add($class, ['fileName' => $name]);
            file_put_contents(self::UPLOADS.$name, $name);
            touch(self::UPLOADS.$name, time() - 86400);
        }
    }

    #[Process]
    public function cleanup(App $app): void
    {
        $app->command('vich:cleanup', ['--force' => true]);
    }

    #[AtEnd]
    public function everyRowHasItsFile(): bool
    {
        foreach ([...Model::rows('photo'), ...Model::rows('document')] as $row) {
            if (!is_file(self::UPLOADS.$row['file_name'])) {
                return false;
            }
        }

        return true;
    }
}
