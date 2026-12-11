<?php

namespace App\Command;

use App\Service\Database;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/** Applies migrations/*.sql in order (idempotent) and, with --seed, loads demo listings when the table is empty. */
#[AsCommand(name: 'app:db:init', description: 'Create the marketplace schema and optional demo data')]
final class DbInitCommand extends Command
{
    private const LISTINGS = [
        ['Harbour loft with balcony', 'Lisbon', 12500],
        ['Old town studio', 'Porto', 8900],
        ['Garden cottage', 'Sintra', 14000],
        ['Beach apartment', 'Faro', 11000],
        ['Canal view flat', 'Aveiro', 9500],
    ];

    public function __construct(private readonly Database $db)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('seed', null, InputOption::VALUE_NONE, 'Insert demo listings when empty');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $conn = $this->db->connection();
        $files = glob(dirname(__DIR__, 2).'/migrations/*.sql');
        sort($files);
        foreach ($files as $file) {
            foreach (array_filter(array_map('trim', explode(';', file_get_contents($file)))) as $sql) {
                $conn->executeStatement($sql);
            }
            $output->writeln('applied '.basename($file));
        }
        if ($input->getOption('seed') && 0 === (int) $conn->fetchOne('SELECT COUNT(*) FROM listing')) {
            foreach (self::LISTINGS as [$title, $city, $price]) {
                $conn->insert('listing', ['title' => $title, 'city' => $city, 'price' => $price]);
            }
            $output->writeln(sprintf('seeded %d listings', count(self::LISTINGS)));
        }

        return Command::SUCCESS;
    }
}
