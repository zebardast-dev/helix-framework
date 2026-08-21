<?php

namespace Helix\Tests\Fixtures\Components\Layout;

use Illuminate\View\Component;

class Panel extends Component
{
    public function render()
    {
        return view('components.layout.panel');
    }
}
