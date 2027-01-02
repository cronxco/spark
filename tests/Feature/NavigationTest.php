<?php

namespace Tests\Feature;

use App\Models\Block;
use App\Models\Event;
use App\Models\Integration;
use App\Models\User;
use App\Support\Navigation;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * The web shell, menu and page header (Cronx Design Framework 12.1, 12.12 and 17.5).
 */
class NavigationTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create(['email_verified_at' => now()]);
        $this->actingAs($this->user);
    }

    /**
     * @return array<string, array{string, string|null}>
     */
    public static function pages(): array
    {
        return [
            'today' => ['today.main', 'Day'],
            'yesterday' => ['day.yesterday', 'Day'],
            'money' => ['money', 'Money'],
            'receipts' => ['receipts.index', 'Money'],
            'bookmarks' => ['bookmarks', 'Bookmarks'],
            'metrics' => ['metrics.index', 'Metrics'],
            'tags' => ['tags.index', 'Tags'],
            'settings' => ['settings.profile', null],
            'updates' => ['updates.index', null],
        ];
    }

    #[Test]
    #[DataProvider('pages')]
    public function the_menu_and_dock_mark_the_current_place(string $route, ?string $place): void
    {
        $page = $this->page(route($route));

        $this->assertSame($place === null ? [] : [$place], $this->texts($page, '//nav[contains(@class, "group/nav")]//a[@aria-current="page"]/span[1]'));

        $inDock = in_array($place, array_column(Navigation::primary(), 'label'), true);
        $this->assertSame($inDock ? [$place] : [], $this->texts($page, '//nav[contains(@class, "dock")]/a[@aria-current="page"]/span'));
        $this->assertSame($place !== null && ! $inDock ? 1 : 0, $page->query('//button[@popovertarget="more-menu"][@aria-current="true"]')->length);
    }

    #[Test]
    public function an_event_and_its_block_mark_day(): void
    {
        $integration = Integration::factory()->create(['user_id' => $this->user->id]);
        $event = Event::factory()->create(['integration_id' => $integration->id]);
        $block = Block::factory()->create(['event_id' => $event->id]);

        foreach ([route('events.show', $event), route('blocks.show', $block)] as $url) {
            $this->assertSame(['Day'], $this->texts($this->page($url), '//nav[contains(@class, "group/nav")]//a[@aria-current="page"]/span[1]'));
        }
    }

    #[Test]
    public function every_place_is_in_the_menu_and_on_phones(): void
    {
        $page = $this->page(route('money'));

        $menu = $this->texts($page, '//nav[contains(@class, "group/nav")]//a/span[1]');
        $phone = [
            ...$this->texts($page, '//nav[contains(@class, "dock")]/a/span'),
            ...$this->texts($page, '//nav[@id="more-menu"]/a'),
        ];

        $this->assertSame(['Day', 'Flint', 'Money', 'Bookmarks', 'Tasks & Projects', 'Metrics', 'Map', 'Media', 'Tags'], $menu);
        $this->assertSame($menu, $phone);
    }

    #[Test]
    public function only_admins_see_admin(): void
    {
        $this->get(route('money'))->assertDontSee(route('admin.index'), false);

        $this->user->forceFill(['is_admin' => true])->save();

        $this->get(route('money'))->assertSee(route('admin.index'), false);
    }

    #[Test]
    public function the_side_menu_stays_collapsed_after_a_reload(): void
    {
        $nav = '//nav[contains(@class, "group/nav")]';

        $this->assertTrue($this->page(route('money'))->query($nav)->item(0)->hasAttribute('data-expanded'));

        $this->withSession(['mary-sidebar-collapsed' => 'true']);

        $this->assertFalse($this->page(route('money'))->query($nav)->item(0)->hasAttribute('data-expanded'));
    }

    #[Test]
    public function the_shell_has_a_skip_link_and_allows_zoom(): void
    {
        $this->get(route('money'))
            ->assertSee('href="#main"', false)
            ->assertSee('id="main"', false)
            ->assertSee('viewport-fit=cover', false)
            ->assertDontSee('user-scalable', false)
            ->assertDontSee('fonts.googleapis.com', false);
    }

    #[Test]
    public function the_page_header_is_the_only_h1_and_names_the_browser_tab(): void
    {
        $page = $this->page(route('metrics.index'));

        $this->assertSame(['Metrics'], $this->texts($page, '//h1'));
        $this->assertSame(['Metrics - ' . config('app.name')], $this->texts($page, '//title'));
    }

    #[Test]
    public function the_page_header_draws_one_link_to_the_parent(): void
    {
        $html = Blade::render('<x-header title="Fish & chips" parent-url="/money" parent-name="Money" separator />');

        $this->assertMatchesRegularExpression('/<a href="\/money"[^>]*>.*Money\s*<\/a>/s', $html);
        $this->assertStringContainsString('<span>Fish &amp; chips</span>', $html);
        $this->assertSame('Fish & chips', request()->attributes->get('page_title'));
    }

    private function page(string $url): DOMXPath
    {
        $document = new DOMDocument;
        @$document->loadHTML('<?xml encoding="utf-8"?>' . $this->get($url)->assertOk()->getContent());

        return new DOMXPath($document);
    }

    /**
     * @return array<int, string>
     */
    private function texts(DOMXPath $page, string $query): array
    {
        return array_map(
            fn ($node): string => trim(preg_replace('/\s+/', ' ', $node->textContent)),
            iterator_to_array($page->query($query), false),
        );
    }
}
