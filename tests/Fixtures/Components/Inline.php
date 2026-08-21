<?php

namespace Helix\Tests\Fixtures\Components;

use Illuminate\View\Component;

/**
 * Illuminate lets render() return a raw template string. Helix does not bind a
 * "config" service, which that path needs, so this is pinned as unsupported.
 */
class Inline extends Component
{
    public function render()
    {
        return '<b>inline</b>';
    }
}
