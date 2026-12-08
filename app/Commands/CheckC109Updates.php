<?php

namespace App\Commands;

use App\Controllers\Circlems;

class CheckC109Updates extends CheckC108Updates
{
    protected $name = 'circlems:check-c109-updates';
    protected $description = 'Check C109 Circle.ms favorites; notify only locally tracked circles.';
    protected $usage = 'circlems:check-c109-updates [--event 240] [--no-line]';
    protected $options = [
        '--event' => 'Circle.ms event ID. Must be 240 (C109).',
        '--no-line' => 'Skip LINE push notification.',
    ];
    protected int $defaultEventId = 240;
    protected string $catalogTable = 'c109_circles';
    protected string $eventLabel = 'C109';

    protected function checker(): Circlems
    {
        return new class extends Circlems {
            protected string $catalogTable = 'c109_circles';
        };
    }
}
