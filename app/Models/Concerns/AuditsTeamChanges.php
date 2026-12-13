<?php

namespace App\Models\Concerns;

use App\Services\AdminActivityLogger;

trait AuditsTeamChanges
{
    protected static function bootAuditsTeamChanges(): void
    {
        foreach (['created', 'updated', 'deleted', 'restored'] as $event) {
            static::registerModelEvent($event, function ($record) use ($event): void {
                app(AdminActivityLogger::class)->log('team_'.$event, class_basename($record).' '.$event, metadata: [
                    'record_type' => class_basename($record), 'record_id' => $record->getKey(),
                    'fields' => array_keys($record->getChanges()),
                ]);
            });
        }
    }
}
