<?php

namespace App\Enums;

enum AssignmentStatus: string
{
    case New = 'new';
    case Assigned = 'assigned';
    case InProgress = 'in_progress';
    case Review = 'review';
    case Done = 'done';
    case Overdue = 'overdue';
    case Cancelled = 'cancelled';

    /** @return list<string> статусы «в работе» (активные поручения) */
    public static function open(): array
    {
        return ['new', 'assigned', 'in_progress', 'review', 'overdue'];
    }

    /**
     * Допустимые переходы: [из => [в => кто может]]
     *   work    — исполнитель/соисполнитель (или руководитель)
     *   approve — руководитель отдела/руководство (permission assignments.approve)
     */
    public static function transitions(): array
    {
        return [
            'new' => ['assigned' => 'approve', 'in_progress' => 'work', 'cancelled' => 'approve'],
            'assigned' => ['in_progress' => 'work', 'cancelled' => 'approve'],
            'in_progress' => ['review' => 'work', 'cancelled' => 'approve'],
            'overdue' => ['in_progress' => 'work', 'review' => 'work', 'cancelled' => 'approve'],
            'review' => ['done' => 'approve', 'in_progress' => 'approve', 'cancelled' => 'approve'],
        ];
    }
}
