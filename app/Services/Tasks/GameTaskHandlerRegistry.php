<?php

namespace App\Services\Tasks;

use App\Contracts\Tasks\GameTaskHandler;
use App\Enums\TimedQueueType;
use App\Models\TimedQueueItem;
use InvalidArgumentException;

final class GameTaskHandlerRegistry
{
    /**
     * @var array<string, GameTaskHandler>
     */
    private array $handlers = [];

    /**
     * @param  iterable<GameTaskHandler>  $handlers
     */
    public function __construct(iterable $handlers)
    {
        foreach ($handlers as $handler) {
            $this->handlers[$handler->queueType()->value] = $handler;
        }
    }

    public function forType(TimedQueueType $type): GameTaskHandler
    {
        return $this->handlers[$type->value]
            ?? throw new InvalidArgumentException("No game task handler registered for [{$type->value}].");
    }

    public function forItem(TimedQueueItem $item): GameTaskHandler
    {
        return $this->forType($item->queue_type);
    }

    /**
     * @return list<GameTaskHandler>
     */
    public function all(): array
    {
        return array_values($this->handlers);
    }
}
