<?php

namespace Tests\Feature\Integrations;

use App\Jobs\Data\Immich\PeopleData;
use App\Models\Integration;
use App\Models\IntegrationGroup;
use App\Models\Person;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ImmichPeopleDataTest extends TestCase
{
    use RefreshDatabase;

    private Integration $integration;

    protected function setUp(): void
    {
        parent::setUp();

        $user = User::factory()->create();
        $group = IntegrationGroup::factory()->create([
            'user_id' => $user->id,
            'service' => 'immich',
            'auth_metadata' => ['server_url' => 'https://immich.test', 'api_key' => 'k'],
        ]);
        $this->integration = Integration::factory()->create([
            'user_id' => $user->id,
            'integration_group_id' => $group->id,
            'service' => 'immich',
            'instance_type' => 'photos',
        ]);
    }

    /**
     * @param  array<int, array<string, mixed>>  $people
     */
    private function process(array $people): void
    {
        (new PeopleData($this->integration, ['people' => $people]))->handle();
    }

    private function personLogCount(): int
    {
        return DB::table('activity_log')->where('subject_type', 'like', '%Person')->count();
    }

    #[Test]
    public function it_creates_named_people_and_skips_unnamed_ones(): void
    {
        $this->process([
            ['id' => 'p1', 'name' => 'Ada Lovelace', 'isHidden' => false, 'faces' => [1, 2]],
            ['id' => 'p2', 'name' => ''],
            ['id' => 'p3'],
        ]);

        $this->assertSame(['Ada Lovelace'], Person::query()->pluck('title')->all());
        $this->assertSame(2, Person::query()->first()->metadata['face_count']);
    }

    #[Test]
    public function repeating_a_sync_with_no_changes_logs_nothing(): void
    {
        $people = [
            ['id' => 'p1', 'name' => 'Ada Lovelace', 'faces' => [1]],
            ['id' => 'p2', 'name' => ''],
            ['id' => 'p3', 'name' => ''],
        ];

        $this->process($people);
        $time = Person::query()->first()->time;
        $logged = $this->personLogCount();

        $this->travel(2)->hours();
        $this->process($people);

        $this->assertSame($logged, $this->personLogCount());
        $this->assertEquals($time, Person::query()->first()->time);
        $this->assertSame(1, Person::query()->count());
    }

    #[Test]
    public function a_real_change_is_still_logged(): void
    {
        $this->process([['id' => 'p1', 'name' => 'Ada Lovelace', 'faces' => [1]]]);
        $logged = $this->personLogCount();

        $this->process([['id' => 'p1', 'name' => 'Ada Lovelace', 'faces' => [1, 2, 3]]]);

        $this->assertSame(3, Person::query()->first()->metadata['face_count']);
        $this->assertGreaterThan($logged, $this->personLogCount());
    }
}
