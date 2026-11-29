<?php

namespace Atwx\SilverstripeFrontdeskKit\Task;

use Atwx\SilverstripeFrontdeskKit\Model\ReportImporter;
use SilverStripe\Dev\BuildTask;
use SilverStripe\PolyExecution\PolyOutput;
use SilverStripe\Security\Member;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;

/**
 * sake tasks:import-reports – imports the reports defined in code as shared
 * saved reports, once each (see ReportImporter). Safe to run again: only
 * new code reports are imported.
 */
class ImportReportsTask extends BuildTask
{
    protected string $title = 'Import reports';

    protected static string $description = 'Import the reports defined in code (ListView::report()) as shared saved reports, once each.';

    protected static string $commandName = 'import-reports';

    public function getOptions(): array
    {
        return [
            new InputOption('owner', null, InputOption::VALUE_REQUIRED, 'Email of the member who owns the imported reports (default: none)'),
            new InputOption('dry-run', null, InputOption::VALUE_NONE, 'Only show what would be imported'),
        ];
    }

    protected function execute(InputInterface $input, PolyOutput $output): int
    {
        $ownerID = 0;
        $email = (string) $input->getOption('owner');
        if ($email !== '') {
            $owner = Member::get()->find('Email', $email);
            if (!$owner) {
                $output->writeln('No member with this email.');
                return Command::FAILURE;
            }
            $ownerID = (int) $owner->ID;
        }
        $lines = ReportImporter::create()->import($ownerID, (bool) $input->getOption('dry-run'));
        foreach ($lines ?: ['No reports defined in code.'] as $line) {
            $output->writeln($line);
        }
        return Command::SUCCESS;
    }
}
