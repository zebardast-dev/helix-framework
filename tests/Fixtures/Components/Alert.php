<?php

namespace Helix\Tests\Fixtures\Components;

use Illuminate\View\Component;

/**
 * Mirrors what make:component generates: render() returns a view, not a
 * raw template string.
 */
class Alert extends Component
{
    public function __construct(public string $type = 'info') {}

    public function render()
    {
        return view('components.alert');
    }
}
