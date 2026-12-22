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
 * bin/magento sembricks:newest-first:revert: put every "newest first" position (-product_id) back to 0.
 */
class RevertCommand extends Command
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
        $this->setName('sembricks:newest-first:revert')
            ->setDescription('Put the "newest first" positions (-product_id) back to 0')
            ->addOption(
                'category',
                'c',
                InputOption::VALUE_REQUIRED | InputOption::VALUE_IS_ARRAY,
                'Only these category IDs (repeat the option for more). Default: all categories'
            )
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Only show how many assignments would change');
        parent::configure();
    }

    /**
     * @inheritDoc
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $dryRun = (bool)$input->getOption('dry-run');
        $count = $this->positionUpdater->revert((array)$input->getOption('category'), $dryRun);
        if ($dryRun) {
            $output->writeln(sprintf('<info>%d category assignment(s) would be set back to 0.</info>', $count));
            return Command::SUCCESS;
        }
        $output->writeln(sprintf('<info>%d category assignment(s) set back to 0.</info>', $count));
        if ($count > 0) {
            $output->writeln('Run bin/magento indexer:reindex catalog_category_product catalog_product_category'
                . ' (only needed when these indexers are on "Update on Save") and bin/magento cache:flush.');
        }
        return Command::SUCCESS;
    }
}
