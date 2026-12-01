<?php

namespace App\Models\Concerns;

/**
 * Human-readable reference numbers: {PREFIX}-{year}-{id padded to 4}, e.g. TEN-2026-0041.
 *
 * Built from the id, so it can only be assigned after the row exists.
 * The using model must define: const REFERENCE_PREFIX = 'TEN';
 */
trait HasReferenceNumber
{
    public function makeReferenceNumber(): string
    {
        $year = ($this->created_at ?? now())->format('Y');

        return sprintf('%s-%s-%04d', static::REFERENCE_PREFIX, $year, $this->getKey());
    }

    public function assignReferenceNumber(): void
    {
        if ($this->reference_number === null) {
            $this->forceFill(['reference_number' => $this->makeReferenceNumber()])->save();
        }
    }
}
