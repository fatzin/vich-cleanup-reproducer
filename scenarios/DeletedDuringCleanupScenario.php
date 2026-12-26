<?php

use App\Entity\Photo;
use TlaPhp\Php\App;
use TlaPhp\Php\Attribute\AtEnd;
use TlaPhp\Php\Attribute\Process;
use TlaPhp\Php\Attribute\Scenario;
use TlaPhp\Php\Model;
use TlaPhp\Php\Rows;

/**
 * The real vich:cleanup command, and a user who deletes a photo at any moment. TLA-PHP tries every order of the two.
 */
#[Scenario(serial: false)]
final class DeletedDuringCleanupScenario
{
    private const string UPLOADS = __DIR__.'/../public/uploads/';

    public function setUp(): void
    {
        mkdir(self::UPLOADS, 0777, true);
        foreach (['photo-1.txt', 'photo-2.txt', 'photo-3.txt', 'photo-4.txt'] as $name) {
            Rows::add(Photo::class, ['fileName' => $name]);
            file_put_contents(self::UPLOADS.$name, $name);
            touch(self::UPLOADS.$name, time() - 86400);
        }
    }

    #[Process]
    public function cleanup(App $app): void
    {
        $app->command('vich:cleanup', ['--force' => true, '--mapping' => 'photos', '--batch-size' => '2']);
    }

    #[Process]
    public function user(App $app): void
    {
        $app->command('app:delete-photo', ['id' => 1]);
    }

    #[AtEnd]
    public function everyRowHasItsFile(): bool
    {
        foreach (Model::rows('photo') as $row) {
            if (!is_file(self::UPLOADS.$row['file_name'])) {
                return false;
            }
        }

        return true;
    }
}
