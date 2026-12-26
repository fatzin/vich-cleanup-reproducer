# `vich:cleanup` deletes files that are still in use

A small Symfony application with VichUploaderBundle 3.0.0 and SQLite. It shows two ways in which
`vich:cleanup --force` deletes files that a row of the database still refers to.

## Run it

It needs PHP 8.4 with `pdo_sqlite`.

```bash
composer install
php bin/reproduce
```

The script runs the real command four times. All files are in use each time, so none may be lost:

| Run | Files lost |
| --- | --- |
| Control: each mapping has its own directory | 0 of 8 |
| **Bug 1:** two mappings share one directory | **8 of 8** |
| Control: nobody deletes anything during the command | 0 of 8 |
| **Bug 2:** a photo is deleted while the command reads | **1 of 7** |

## Bug 1: two mappings share one directory

`photos` and `documents` have the same `upload_destination` (see `config/packages/vich_uploader.yaml`).
For each mapping, the command collects the file names of that mapping only, but lists the whole directory.
The documents look like orphans to `photos`, and the photos look like orphans to `documents`.

## Bug 2: a row is deleted while the command reads

The command reads the rows in pages, with `LIMIT` and `OFFSET`. When a row of the first page is deleted
before the second page is read, all later rows move up by one. The first row of the second page is never seen,
and its file is deleted as an orphan.

To make this moment certain, `src/EventListener/DeleteDuringCleanup.php` starts a second process that deletes
photo 1 as soon as the command has begun to read. The pages have 2 rows here (`--batch-size=2`).

Without a forced moment, and with the default options of the command:

```bash
php bin/reproduce-unforced
```

It uploads 20,000 photos and runs the command six times: once alone, as a control, and five times while a second process
deletes a random photo about every 20 ms. In the control no file is lost. In each of the five other runs a few files
were lost (2 to 5 here). That is far more deletions than on a usual site, where this will be rare. It needs more rows
than one page holds, which is 1,000 by default.

## Every order, with TLA-PHP

[TLA-PHP](https://github.com/fatzin/tla-php) is a model checker for PHP. It runs the real command of the bundle, with a
model in place of the database and the disk, and tries every order of the steps of two processes, so nothing has to be
forced. It shows both bugs with the steps that lead to them, and finds no error with `fix.patch`.
Here it needs the `intl` extension of PHP too.

```bash
composer require --dev tla-php/tla
php bin/console cache:warmup --env=prod
vendor/bin/tla php scenarios
```

## With a correction

`fix.patch` changes only `src/Command/CleanupCommand.php` of the bundle. Each page now starts after the
last id of the page before it, so a deleted row hides nothing, and the files of the other mappings that store in the
same place are taken into account.

```bash
patch -p1 -d vendor/vich/uploader-bundle < fix.patch
php bin/reproduce            # "No run lost a file."
php bin/reproduce-unforced   # "No run lost a file."
patch -R -p1 -d vendor/vich/uploader-bundle < fix.patch
```
