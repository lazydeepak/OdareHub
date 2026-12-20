<?php
declare(strict_types=1);

namespace Apps\Studio\Services;

/**
 * Responsibility: Computes the next best Studio task action, its explanation basis and how many downstream tasks it unblocks.
 * Layer: Apps\Studio\Services
 * Dependencies: None; operates on task arrays.
 * Key Side Effects: None; pure prioritization.
 */
final class StudioNextActionService
{
    /**
     * Compute the next best action for a user based on blocking relationships and SLA.
     * @param string $dashboardType operator|qc|dispatch|admin
     * @param array<int,array<string,mixed>> $tasks Current task list
     * @return array<string,mixed>
     */
    public static function computeNextBestAction(string $dashboardType, array $tasks): array
    {
        if (count($tasks) === 0) {
            return [
                'has_next_action' => false,
                'next_action' => null,
                'reason' => 'no_tasks',
                'explanation' => 'No tasks requiring your attention.',
                'blocked_downstream_count' => 0,
            ];
        }

        // Priority 1: Overdue tasks
        foreach ($tasks as $task) {
            if ($task['is_overdue']) {
                $blockedCount = self::countBlockedDownstreamTasks($task, $tasks, $dashboardType);
                return [
                    'has_next_action' => true,
                    'next_action' => $task,
                    'reason' => 'overdue',
                    'explanation' => 'This task is overdue and requires immediate attention.',
                    'blocked_downstream_count' => $blockedCount,
                    'blocking_explanation' => $blockedCount > 0
                        ? 'Completing this task will unblock ' . $blockedCount . ' downstream task' . ($blockedCount !== 1 ? 's' : '') . '.'
                        : null,
                ];
            }
        }

        // Priority 2: Blocking tasks (tasks that unblock downstream work)
        foreach ($tasks as $task) {
            $blockedCount = self::countBlockedDownstreamTasks($task, $tasks, $dashboardType);
            if ($blockedCount > 0) {
                return [
                    'has_next_action' => true,
                    'next_action' => $task,
                    'reason' => 'blocking_others',
                    'explanation' => 'This task is blocking ' . $blockedCount . ' downstream task' . ($blockedCount !== 1 ? 's' : '') . '.',
                    'blocked_downstream_count' => $blockedCount,
                    'blocking_explanation' => 'Completing this task will unblock ' . $blockedCount . ' downstream task' . ($blockedCount !== 1 ? 's' : '') . '.',
                ];
            }
        }

        // Priority 3: Near SLA breach tasks
        foreach ($tasks as $task) {
            if ($task['is_delayed']) {
                $blockedCount = self::countBlockedDownstreamTasks($task, $tasks, $dashboardType);
                return [
                    'has_next_action' => true,
                    'next_action' => $task,
                    'reason' => 'near_sla_breach',
                    'explanation' => 'This task is approaching SLA breach and should be prioritized.',
                    'blocked_downstream_count' => $blockedCount,
                    'blocking_explanation' => $blockedCount > 0
                        ? 'Completing this task will unblock ' . $blockedCount . ' downstream task' . ($blockedCount !== 1 ? 's' : '') . '.'
                        : null,
                ];
            }
        }

        // Priority 4: First task in normal priority (oldest created)
        if (count($tasks) > 0) {
            $nextTask = $tasks[0];
            $blockedCount = self::countBlockedDownstreamTasks($nextTask, $tasks, $dashboardType);
            return [
                'has_next_action' => true,
                'next_action' => $nextTask,
                'reason' => 'normal_priority',
                'explanation' => 'This is the next task in your queue.',
                'blocked_downstream_count' => $blockedCount,
                'blocking_explanation' => $blockedCount > 0
                    ? 'Completing this task will unblock ' . $blockedCount . ' downstream task' . ($blockedCount !== 1 ? 's' : '') . '.'
                    : null,
            ];
        }

        return [
            'has_next_action' => false,
            'next_action' => null,
            'reason' => 'no_suitable_task',
            'explanation' => 'No suitable next action found.',
            'blocked_downstream_count' => 0,
        ];
    }

    /**
     * Count downstream tasks blocked by completion of this task.
     * @param array<string,mixed> $task
     * @param array<int,array<string,mixed>> $allTasks
     * @return int
     */
    private static function countBlockedDownstreamTasks(array $task, array $allTasks, string $dashboardType): int
    {
        $taskStatus = $task['status'] ?? 'draft';
        $blockedCount = 0;

        // Define blocking relationships: QC blocks Dispatch, operator blocks QC, etc.
        $blockingMap = self::taskBlockingRelationships();

        // Get tasks that are blocked by this status transition
        foreach ($allTasks as $downstreamTask) {
            $downstreamStatus = $downstreamTask['status'] ?? 'draft';

            // Check if completing this task would unblock the downstream task
            foreach ($blockingMap as $blockRule) {
                $blockerStatus = $blockRule['blocker_status'];
                $blockedStatus = $blockRule['blocked_status'];
                $unblocksTo = $blockRule['unblocks_to'];

                if ($taskStatus === $blockerStatus && $downstreamStatus === $blockedStatus) {
                    // This task blocks the downstream task
                    if ((string)($task['id'] ?? '') !== (string)($downstreamTask['id'] ?? '')) {
                        $blockedCount++;
                    }
                }
            }
        }

        return $blockedCount;
    }

    /**
     * Define blocking relationships between task statuses.
     * Simple v1: QC blocks dispatch, production blocks QC
     * @return array<int,array<string,string>>
     */
    private static function taskBlockingRelationships(): array
    {
        return [
            // in_progress → completed blocks QC from approving
            ['blocker_status' => 'in_progress', 'blocked_status' => 'completed', 'unblocks_to' => 'completed'],
            // completed → approved blocks dispatch from dispatching
            ['blocker_status' => 'completed', 'blocked_status' => 'approved', 'unblocks_to' => 'approved'],
            // in_progress blocks completed
            ['blocker_status' => 'in_progress', 'blocked_status' => 'draft', 'unblocks_to' => 'in_progress'],
        ];
    }
}
