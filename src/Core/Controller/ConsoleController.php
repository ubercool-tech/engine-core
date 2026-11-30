<?php

declare(strict_types=1);

namespace Engine\Core\Controller;

use Engine\Core\App\Contract\InteractionHandlerInterface;
use Engine\Core\App\Contract\ProgressOutputHandlerInterface;
use Engine\Core\App\Contract\StyledOutputHandlerInterface;
use Symfony\Component\Console\Helper\ProgressBar;
use Symfony\Component\Console\Input\ArgvInput;
use Symfony\Component\Console\Output\ConsoleOutput;
use Symfony\Component\Console\Style\SymfonyStyle;

abstract class ConsoleController implements
    InteractionHandlerInterface,
    StyledOutputHandlerInterface,
    ProgressOutputHandlerInterface
{
    private ?SymfonyStyle $console = null;

    private ?ProgressBar $progressBar = null;

    /**
     * @return SymfonyStyle
     */
    protected function getConsole(): SymfonyStyle
    {
        if ($this->console === null) {
            $this->console = new SymfonyStyle(
                new ArgvInput(),
                new ConsoleOutput(),
            );
        }

        return $this->console;
    }

    /**
     * @return ProgressBar
     */
    protected function getProgressBar(): ProgressBar
    {
        if ($this->progressBar === null) {
            $this->progressBar = new ProgressBar(
                $this->getConsole(),
            );

            $this->progressBar->setFormat(
                '%current%/%max% [%bar%] %percent:3s%% %elapsed:6s% %message%'
            );
        }

        return $this->progressBar;
    }

    /**
     * @param string $message
     *
     * @return bool
     */
    public function confirm(string $message): bool
    {
        return $this
            ->getConsole()
            ->confirm($message);
    }

    /**
     * @param string $question
     *
     * @return string
     */
    public function ask(string $question): string
    {
        return (string) $this
            ->getConsole()
            ->ask($question);
    }

    /**
     * @param mixed $response
     *
     * @return void
     */
    public function outputResponse(mixed $response): void
    {
        if (is_array($response)) {
            $response = print_r($response, true);
        }

        if (is_bool($response)) {
            $response = $response ? 'true' : 'false';
        }

        if ($response === null) {
            $response = 'null';
        }

        $this
            ->getConsole()
            ->writeln((string) $response);
    }

    /**
     * @param int $max
     *
     * @return void
     */
    public function progressStart(int $max): void
    {
        $progressBar = $this->getProgressBar();
        $progressBar->setMaxSteps($max);
        $progressBar->start();
    }

    /**
     * @param string $message
     *
     * @return void
     */
    public function progressMessage(string $message): void
    {
        $this
            ->getProgressBar()
            ->setMessage($message);
    }

    /**
     * @param int $steps
     *
     * @return void
     */
    public function progressAdvance(int $steps = 1): void
    {
        $this
            ->getProgressBar()
            ->advance($steps);
    }

    /**
     * @return void
     */
    public function progressFinish(): void
    {
        $this
            ->getProgressBar()
            ->finish();

        $this
            ->getConsole()
            ->newLine();
    }

    /**
     * @param string $message
     *
     * @return void
     */
    public function displayInfo(string $message): void
    {
        $this
            ->getConsole()
            ->writeln('[INFO] ' . $message);
    }

    public function displayInfoBlock(string $message): void
    {
        $this
            ->getConsole()
            ->info($message);
    }

    /**
     * @param string $message
     *
     * @return void
     */
    public function displayError(string $message): void
    {
        $this
            ->getConsole()
            ->error($message);
    }
}
