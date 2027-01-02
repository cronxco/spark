<?php

namespace App\Support;

use App\Models\User;

/**
 * The web menu (Cronx Design Framework 12.12 and 17.5), defined once. The side
 * menu, the dock on phones and Spotlight all draw these places, so their order,
 * names and icons can't differ.
 *
 * @phpstan-type Place array{label: string, icon: string, route: string, active: array<int, string>, hotkey: string|null, subtitle: string}
 */
class Navigation
{
    /**
     * The main places. They come first in the menu and fill the dock.
     *
     * Detail pages mark the place their record belongs to: an event belongs to
     * its day, and a block to its event.
     *
     * @return array<int, Place>
     */
    public static function primary(): array
    {
        return [
            self::place('Day', 'fas.sun', 'today.main', ['today.*', 'day.*', 'tomorrow', 'events.*', 'blocks.*'], 'g d', 'Your events and timeline, day by day'),
            self::place('Flint', 'fas.hexagon-nodes', 'flint.index', ['flint.*'], null, 'Briefings, questions and coaching'),
            self::place('Money', 'fas.sterling-sign', 'money', ['money', 'money.*', 'receipts.*'], 'g m', 'View financial accounts and transactions'),
            self::place('Bookmarks', 'fas.bookmark', 'bookmarks', ['bookmarks', 'bookmarks.*'], 'g b', 'View and manage your saved content'),
        ];
    }

    /**
     * The places under the Explore heading, or behind More on phones.
     *
     * @return array<int, Place>
     */
    public static function explore(): array
    {
        return [
            self::place('Tasks & Projects', 'fas.list-check', 'knowledge.tasks', ['knowledge.*'], null, 'Plan and track your tasks and projects'),
            self::place('Metrics', 'fas.chart-simple', 'metrics.index', ['metrics.*'], 'g x', 'Track trends and anomalies in your data'),
            self::place('Map', 'fas.map', 'map.index', ['map.*', 'places.*'], 'g l', 'Events, objects and places with a location'),
            self::place('Media', 'fas.circle-play', 'media.index', ['media.*'], 'g g', 'Browse your photos and artwork'),
            self::place('Tags', 'fas.tag', 'tags.index', ['tags.*'], 'g t', 'Browse and manage tags'),
        ];
    }

    /**
     * Admin is the last place, for those who have it.
     *
     * @return Place|null
     */
    public static function admin(?User $user): ?array
    {
        return $user?->is_admin
            ? self::place('Admin', 'fas.shield-halved', 'admin.index', ['admin.*'], 'g a', 'Data checks, logs and system tools')
            : null;
    }

    /**
     * Settings, connections and updates live in the account menu only.
     *
     * @return array<int, Place>
     */
    public static function account(): array
    {
        return [
            self::place('Profile', 'fas.user', 'settings.profile', ['settings.profile'], 'g s', 'Manage your profile information'),
            self::place('Password', 'fas.lock', 'settings.password', ['settings.password'], null, 'Change your password'),
            self::place('Sessions', 'fas.desktop', 'settings.sessions', ['settings.sessions'], null, 'Manage your active sessions'),
            self::place('Notification settings', 'fas.bell', 'settings.notifications', ['settings.notifications'], null, 'Choose how Spark notifies you'),
            self::place('API tokens', 'fas.key', 'settings.api-tokens', ['settings.api-tokens'], null, 'Manage access for other apps'),
            self::place('Integrations', 'fas.puzzle-piece', 'integrations.index', ['integrations.*', 'plugins.*'], null, 'Manage your connected services'),
            self::place('Updates', 'fas.rotate', 'updates.index', ['updates.*'], 'g u', 'See when each integration last synced'),
        ];
    }

    /**
     * @param  Place  $place
     */
    public static function isCurrent(array $place): bool
    {
        return request()->routeIs($place['active']);
    }

    /**
     * @param  array<int, string>  $active
     * @return Place
     */
    private static function place(string $label, string $icon, string $route, array $active, ?string $hotkey, string $subtitle): array
    {
        return [
            'label' => $label,
            'icon' => $icon,
            'route' => $route,
            'active' => $active,
            'hotkey' => $hotkey,
            'subtitle' => $subtitle,
        ];
    }
}
