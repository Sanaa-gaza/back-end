<?php

namespace App\Actions\Projects;

use App\Exceptions\InvalidTenderTransition;
use App\Models\Project;
use App\Models\ProjectChecklistItem;
use App\Models\User;

/**
 * The institution's two fixed checklists on a project: before start (S3-10)
 * and at handover (S3-13). Items come from config/projects.php; the database
 * only remembers who ticked what and when.
 */
class ProjectChecklist
{
    /** Checklist phase => config key, and the only project status it can be edited in. */
    public const PHASES = [
        'start' => ['config' => 'projects.start_checklist', 'editable_in' => 'pending'],
        'handover' => ['config' => 'projects.handover_checklist', 'editable_in' => 'delivery'],
    ];

    /** Which checklist an item key belongs to, or null for an unknown key. */
    public static function phaseOf(string $itemKey): ?string
    {
        foreach (self::PHASES as $phase => $meta) {
            if (array_key_exists($itemKey, config($meta['config']))) {
                return $phase;
            }
        }

        return null;
    }

    public static function isEditable(Project $project, string $phase): bool
    {
        return $project->status === self::PHASES[$phase]['editable_in'];
    }

    /**
     * The checklist as the screens show it, in config order. Expects
     * checklistItems.checker loaded on the project.
     */
    public static function present(Project $project, string $phase): array
    {
        $rows = $project->checklistItems->where('phase', $phase)->keyBy('item_key');

        $items = collect(config(self::PHASES[$phase]['config']))
            ->map(function (string $label, string $key) use ($rows) {
                $row = $rows->get($key);
                $checked = $row?->checked_at !== null;

                return [
                    'key' => $key,
                    'label' => $label,
                    'checked' => $checked,
                    'checked_at' => $checked ? $row->checked_at : null,
                    'checked_by' => $checked && $row->checker
                        ? ['id' => $row->checker->id, 'name' => $row->checker->full_name]
                        : null,
                ];
            })
            ->values();

        $done = $items->where('checked', true)->count();

        return [
            'items' => $items,
            'done' => $done,
            'total' => $items->count(),
            'is_complete' => $done === $items->count(),
            'can_edit' => self::isEditable($project, $phase),
        ];
    }

    public static function isComplete(Project $project, string $phase): bool
    {
        $required = array_keys(config(self::PHASES[$phase]['config']));

        $checked = $project->checklistItems()
            ->where('phase', $phase)
            ->whereNotNull('checked_at')
            ->whereIn('item_key', $required)
            ->count();

        return $checked === count($required);
    }

    /** Ticks or unticks one item. Unticking clears who and when. */
    public function set(Project $project, string $phase, string $itemKey, bool $checked, User $by): void
    {
        if (! self::isEditable($project, $phase)) {
            throw new InvalidTenderTransition($phase === 'start'
                ? 'لا يمكن تعديل قائمة التحقق قبل البدء إلا والمشروع بانتظار التأكيد.'
                : 'لا يمكن تعديل قائمة تحقق التسليم إلا والمشروع في مرحلة التسليم.');
        }

        $row = ProjectChecklistItem::firstOrNew(
            ['project_id' => $project->id, 'phase' => $phase, 'item_key' => $itemKey],
        );

        // Ticking an already ticked item keeps the original who and when.
        if ($checked && $row->checked_at !== null) {
            return;
        }

        $row->fill($checked
            ? ['checked_at' => now(), 'checked_by' => $by->id]
            : ['checked_at' => null, 'checked_by' => null])->save();
    }
}
