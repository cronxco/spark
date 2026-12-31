<?php

namespace App\Jobs\Data\Immich;

use App\Jobs\Base\BaseProcessingJob;
use App\Models\Person;
use App\Services\ImmichUrlBuilder;
use Illuminate\Support\Facades\Log;

class PeopleData extends BaseProcessingJob
{
    /**
     * Get the service name for this job
     */
    protected function getServiceName(): string
    {
        return 'immich';
    }

    /**
     * Get the job type for logging
     */
    protected function getJobType(): string
    {
        return 'people';
    }

    /**
     * Process the raw people data and create/update Person objects.
     *
     * Unnamed people are skipped: Person objects are keyed by title, so every
     * unnamed face would share one object and overwrite it on each sync, logging
     * a change each time. Existing people keep their original time so an
     * unchanged person is not marked dirty.
     */
    protected function process(): void
    {
        $people = $this->rawData['people'] ?? [];

        if (empty($people)) {
            Log::info('No people to process for Immich integration', [
                'integration_id' => $this->integration->id,
            ]);

            return;
        }

        $urlBuilder = app(ImmichUrlBuilder::class);
        $serverUrl = $this->integration->group->auth_metadata['server_url'] ?? null;

        $skipped = 0;

        foreach ($people as $personData) {
            $personName = trim((string) ($personData['name'] ?? ''));
            $personId = $personData['id'] ?? null;

            if ($personName === '') {
                $skipped++;

                continue;
            }

            // Build person thumbnail URL if available
            $thumbnailUrl = null;
            if ($serverUrl && $personId) {
                $thumbnailUrl = $urlBuilder->getPersonThumbnailUrl($serverUrl, $personId);
            }

            $person = Person::firstOrNew([
                'user_id' => $this->integration->user_id,
                'concept' => 'person',
                'type' => 'immich_person',
                'title' => $personName,
            ]);

            if (! $person->exists) {
                $person->time = now();
            }

            $person->fill([
                'metadata' => [
                    'immich_person_id' => $personId,
                    'birth_date' => $personData['birthDate'] ?? null,
                    'is_hidden' => $personData['isHidden'] ?? false,
                    'face_count' => count($personData['faces'] ?? []),
                ],
                'media_url' => $thumbnailUrl,
            ])->save();
        }

        Log::info('Processed people for Immich integration', [
            'integration_id' => $this->integration->id,
            'people_count' => count($people),
            'unnamed_skipped' => $skipped,
        ]);
    }
}
