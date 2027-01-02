<?php

namespace App\View\Components;

use Closure;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Illuminate\View\Component;

/**
 * The page header (Cronx Design Framework 12.1 and 12.12). It replaces
 * maryUI's `x-header` and keeps its props, so every page gets one `h1`, a
 * readable subtitle and a browser tab that names the page.
 */
class Header extends Component
{
    /**
     * @param  string|null  $parentUrl  A detail page's fixed parent, drawn as one link above the title.
     */
    public function __construct(
        public ?string $title = null,
        public ?string $subtitle = null,
        public ?bool $separator = false,
        public ?string $parentUrl = null,
        public ?string $parentName = null,
        public ?string $icon = null,
        public ?string $iconClasses = null,
        public ?string $progressIndicator = null,
        public string $progressIndicatorClass = 'progress-primary',
        public mixed $middle = null,
        public mixed $actions = null,
    ) {}

    public function progressTarget(): ?string
    {
        return $this->progressIndicator === '1' ? null : $this->progressIndicator;
    }

    /**
     * The layout falls back to this for the browser tab when a page sets no title.
     */
    public function namePage(string|Htmlable|null $title): void
    {
        $text = Str::squish(html_entity_decode(strip_tags($title instanceof Htmlable ? $title->toHtml() : (string) e($title)), ENT_QUOTES));

        if ($text !== '') {
            request()->attributes->set('page_title', $text);
        }
    }

    public function render(): View|Closure|string
    {
        return view('components.page-header');
    }
}
