<?php

namespace App\Support;

use Symfony\Component\Console\Helper\ProgressBar;
use Symfony\Component\Console\Output\OutputInterface;

class ConsoleProgress
{
    private ?ProgressBar $bar = null;

    public function __construct(private readonly OutputInterface $output) {}

    public function start(string $label, int $total): void
    {
        $this->output->writeln('<info>'.$label.'</info>');

        if ($total === 0) {
            $this->output->writeln(' 0/0 · Tidak ada data.');

            return;
        }

        $this->bar = new ProgressBar($this->output, $total);
        $this->bar->setFormat(' %current%/%max% [%bar%] %percent:3s%% | %elapsed% berjalan | sisa %remaining%');
        $this->bar->setBarWidth(24);
        $this->bar->minSecondsBetweenRedraws(0.5);
        $this->bar->maxSecondsBetweenRedraws(2);
        $this->bar->start();
    }

    public function advance(int $count = 1): void
    {
        $this->bar?->advance($count);
    }

    public function setProgress(int $count): void
    {
        $this->bar?->setProgress($count);
    }

    public function finish(): void
    {
        if ($this->bar !== null) {
            $this->bar->finish();
            $this->output->writeln('');
            $this->bar = null;
        }
    }
}
