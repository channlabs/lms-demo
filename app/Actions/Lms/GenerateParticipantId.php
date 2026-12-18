<?php

namespace App\Actions\Lms;

use App\Models\User;

class GenerateParticipantId
{
    /**
     * Generate sequential participant IDs for a specific batch.
     *
     * Format: DBIBATCHNOMORUT (e.g. DBI01001, DBI01002)
     *
     * @return list<string>
     */
    public function generate(int|string $batch, int $count = 1): array
    {
        $batchPadded = str_pad((string) (int) $batch, 2, '0', STR_PAD_LEFT);
        $prefix = 'DBI'.$batchPadded;

        // Find existing participant IDs with this prefix or batch
        $existing = User::query()
            ->where('participant_id', 'like', $prefix.'%')
            ->orWhere('batch', (int) $batch)
            ->pluck('participant_id');

        $maxSequence = 0;
        foreach ($existing as $pid) {
            // Cut after prefix 'DBIxx' (5 characters)
            $suffix = substr((string) $pid, strlen($prefix));
            if (is_numeric($suffix)) {
                $num = (int) $suffix;
                if ($num > $maxSequence) {
                    $maxSequence = $num;
                }
            }
        }

        $ids = [];
        for ($i = 1; $i <= $count; $i++) {
            $seq = $maxSequence + $i;
            $seqPadded = str_pad((string) $seq, 3, '0', STR_PAD_LEFT);
            $ids[] = $prefix.$seqPadded;
        }

        return $ids;
    }

    /**
     * Get preview of the next participant ID for a batch.
     */
    public function next(int|string $batch): string
    {
        return $this->generate($batch, 1)[0];
    }
}

