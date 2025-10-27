<?php

namespace App\View\Components;

use Illuminate\View\Component;

class StatCard extends Component
{
    public $title;
    public $value;
    public $color;

    /**
     * Create a new component instance.
     */
    public function __construct($title, $value, $color = 'gray')
    {
        $this->title = $title;
        $this->value = $value;
        $this->color = $color; // misal: green, blue, red, indigo
    }

    /**
     * Get the view / contents that represent the component.
     */
    public function render()
    {
        return view('components.stat-card');
    }
}
