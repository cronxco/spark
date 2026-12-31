<?php

namespace Tests\Feature\Console;

use App\Models\EventObject;
use App\Models\Person;
use App\Models\User;
use App\Support\PulseCommands;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PrunePersonActivityChurnTest extends TestCase
{
    use RefreshDatabase;

    private string $unnamedId;

    private string $namedId;

    protected function setUp(): void
    {
        parent::setUp();

        $user = User::factory()->create();
        $this->unnamedId = $this->person($user, '');
        $this->namedId = $this->person($user, 'Ada Lovelace');
    }

    #[Test]
    public function a_dry_run_deletes_nothing(): void
    {
        $this->seedRows();

        $this->artisan('activity-log:prune-person-churn', ['--dry-run' => true])
            ->expectsOutputToContain('Dry run: nothing was deleted.')
            ->assertSuccessful();

        $this->assertSame(5, DB::table('activity_log')->count());
    }

    #[Test]
    public function it_deletes_only_churn_rows_and_keeps_real_changes(): void
    {
        $ids = $this->seedRows();

        $this->artisan('activity-log:prune-person-churn', ['--batch-size' => 1])
            ->expectsOutputToContain('Deleted 2 activity log row(s).')
            ->assertSuccessful();

        $remaining = DB::table('activity_log')->pluck('id')->all();
        sort($remaining);
        $expected = [$ids['real_change'], $ids['time_and_real'], $ids['other_subject']];
        sort($expected);
        $this->assertSame($expected, $remaining);
    }

    #[Test]
    public function it_is_available_from_the_pulse_page(): void
    {
        $this->assertArrayHasKey('activity-log:prune-person-churn', PulseCommands::all());
    }

    private function person(User $user, string $title): string
    {
        $id = (string) Str::uuid();

        DB::table('objects')->insert([
            'id' => $id,
            'user_id' => $user->id,
            'concept' => 'person',
            'type' => 'immich_person',
            'title' => $title,
            'time' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $id;
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  array<string, mixed>  $old
     */
    private function log(string $subjectType, string $subjectId, array $attributes, array $old = []): int
    {
        return DB::table('activity_log')->insertGetId([
            'log_name' => 'changelog',
            'description' => 'updated',
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'properties' => json_encode(['attributes' => $attributes, 'old' => $old]),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * @return array<string, int>
     */
    private function seedRows(): array
    {
        return [
            'unnamed' => $this->log(Person::class, $this->unnamedId, ['metadata' => ['face_count' => 2]]),
            'time_only' => $this->log(Person::class, $this->namedId, ['time' => '2026-12-25T08:00:00Z'], ['time' => '2026-12-25T07:00:00Z']),
            'real_change' => $this->log(Person::class, $this->namedId, ['metadata' => ['face_count' => 3]], ['metadata' => ['face_count' => 1]]),
            'time_and_real' => $this->log(Person::class, $this->namedId, ['time' => 'x', 'metadata' => ['face_count' => 4]]),
            'other_subject' => $this->log(EventObject::class, $this->unnamedId, ['time' => 'x']),
        ];
    }
}
