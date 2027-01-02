<?php

namespace App\View\Components;

use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class AppBrand extends Component
{
    /**
     * Create a new component instance.
     */
    public function __construct()
    {
        //
    }

    /**
     * Get the view / contents that represent the component.
     */
    public function render(): View|Closure|string
    {
        return <<<'HTML'
                <a href="/" wire:navigate class="flex min-h-11 flex-1 items-center" aria-label="{{ config('app.name') }}">
                    <x-app-logo class="w-24" aria-hidden="true" />
                </a>
            HTML;
    }
}
