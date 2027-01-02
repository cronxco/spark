<?php

namespace App\Spotlight\Queries\Navigation;

use App\Support\Navigation;
use Illuminate\Support\Str;
use WireElements\Pro\Components\Spotlight\SpotlightQuery;
use WireElements\Pro\Components\Spotlight\SpotlightResult;

class CoreNavigationQuery
{
    private const KEYWORDS = [
        'money' => 'finance',
        'metrics.index' => 'trends',
    ];

    /**
     * Every place in the menu, under the same name, plus Updates.
     */
    public static function make(): SpotlightQuery
    {
        return SpotlightQuery::asDefault(function (string $query) {
            $updates = collect(Navigation::account())->firstWhere('route', 'updates.index');

            return collect([...Navigation::primary(), ...Navigation::explore(), $updates])
                ->filter(fn (array $place): bool => blank($query) || Str::contains(
                    strtolower($place['label'] . ' ' . (self::KEYWORDS[$place['route']] ?? '')),
                    strtolower($query),
                ))
                ->map(fn (array $place) => SpotlightResult::make()
                    ->setTitle($place['label'])
                    ->setSubtitle($place['subtitle'])
                    ->setTypeahead('Go to ' . $place['label'])
                    ->setIcon($place['icon'])
                    ->setGroup('navigation')
                    ->setPriority($place === $updates ? 2 : 1)
                    ->setAction('jump_to', ['path' => route($place['route'])]))
                ->values();
        });
    }
}
