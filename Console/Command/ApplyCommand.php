<?php
/**
 * Copyright (c) SemBricks (https://sembricks.com)
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace Sembricks\NewestFirst\Console\Command;

use Sembricks\NewestFirst\Model\PositionUpdater;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * bin/magento sembricks:newest-first:apply: give existing category assignments the position -product_id.
 */
class ApplyCommand extends Command
{
    /**
     * @param PositionUpdater $positionUpdater
     * @param string|null $name
     */
    public function __construct(
        private readonly PositionUpdater $positionUpdater,
        ?string $name = null
    ) {
        parent::__construct($name);
    }

    /**
     * @inheritDoc
     */
    protected function configure(): void
    {
        $this->setName('sembricks:newest-first:apply')
            ->setDescription('Sort existing products newest first in categories (position = -product_id)')
            ->addOption(
                'category',
                'c',
                InputOption::VALUE_REQUIRED | InputOption::VALUE_IS_ARRAY,
                'Only these category IDs (repeat the option for more). Default: all categories'
            )
            ->addOption(
                'positions',
                'p',
                InputOption::VALUE_REQUIRED,
                'Comma separated positions to replace, e.g. "0,1" after a migration that set every position to 1',
                '0'
            )
            ->addOption(
                'copied',
                null,
                InputOption::VALUE_NONE,
                'Also replace negative positions of another product, as copied by "Save & Duplicate"'
            )
            ->addOption('all', null, InputOption::VALUE_NONE, 'Replace every position, also the ones set by hand')
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Only show how many assignments would change');
        parent::configure();
    }

    /**
     * @inheritDoc
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $positions = array_map('intval', array_filter(
            array_map('trim', explode(',', (string)$input->getOption('positions'))),
            'is_numeric'
        ));
        $dryRun = (bool)$input->getOption('dry-run');
        $count = $this->positionUpdater->apply(
            (array)$input->getOption('category'),
            $positions,
            (bool)$input->getOption('all'),
            $dryRun,
            (bool)$input->getOption('copied')
        );
        if ($dryRun) {
            $output->writeln(sprintf('<info>%d category assignment(s) would change.</info>', $count));
            return Command::SUCCESS;
        }
        $output->writeln(sprintf('<info>%d category assignment(s) changed.</info>', $count));
        if ($count > 0) {
            $output->writeln('Run bin/magento indexer:reindex catalog_category_product catalog_product_category'
                . ' (only needed when these indexers are on "Update on Save") and bin/magento cache:flush.');
        }
        return Command::SUCCESS;
    }
}
