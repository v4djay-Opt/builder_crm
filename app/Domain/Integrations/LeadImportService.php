<?php

declare(strict_types=1);

namespace App\Domain\Integrations;

use App\Domain\Leads\LeadIntakeService;
use Symfony\Component\HttpKernel\Exception\HttpException;

/** CSV lead import — row-level results, never partial-silent (docs/11). */
class LeadImportService
{
    /**
     * @return array{imported:int,duplicates:int,review:int,errors:array<int,string>}
     */
    public function importCsv(string $csvContent, string $channel = 'csv_import'): array
    {
        $lines = array_filter(array_map('trim', explode("\n", str_replace("\r\n", "\n", $csvContent))));
        if (! $lines) {
            throw new HttpException(422, 'Empty file.');
        }
        $header = str_getcsv(array_shift($lines));
        $map = array_map(fn ($h) => strtolower(trim($h)), $header);
        foreach (['name'] as $required) {
            if (! in_array($required, $map, true)) {
                throw new HttpException(422, "CSV must include a '{$required}' column.");
            }
        }

        $result = ['imported' => 0, 'duplicates' => 0, 'review' => 0, 'errors' => []];
        $intake = app(LeadIntakeService::class);
        foreach ($lines as $i => $line) {
            $row = str_getcsv($line);
            if (count($row) !== count($map)) {
                $result['errors'][] = 'Row '.($i + 2).': column count mismatch';

                continue;
            }
            $data = array_combine($map, $row);
            try {
                $submission = $intake->submit([
                    'name' => $data['name'] ?? '',
                    'phone' => $data['phone'] ?? null,
                    'email' => $data['email'] ?? null,
                    'project_id' => ($data['project_id'] ?? '') ?: null,
                    'source' => 'import',
                    'source_label' => 'CSV import',
                ], $channel);
                match ($submission->resolution) {
                    'attached' => $result['duplicates']++,
                    'needs_review' => $result['review']++,
                    default => $result['imported']++,
                };
            } catch (\Throwable $e) {
                $result['errors'][] = 'Row '.($i + 2).': '.$e->getMessage();
            }
        }

        return $result;
    }

    /** CSV export of tenant leads — permission-gated by caller. */
    public function exportCsv(iterable $leads): string
    {
        $out = fopen('php://temp', 'r+');
        fputcsv($out, ['id', 'name', 'phone', 'email', 'source', 'stage', 'status', 'created_at']);
        foreach ($leads as $lead) {
            fputcsv($out, [
                $lead->id, $lead->contact?->name, $lead->contact?->phone_e164, $lead->contact?->email,
                $lead->source, $lead->stage?->name, $lead->status, $lead->created_at?->toIso8601String(),
            ]);
        }
        rewind($out);

        return stream_get_contents($out);
    }
}
