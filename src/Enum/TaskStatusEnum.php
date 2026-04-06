<?php

namespace App\Enum;

enum TaskStatusEnum: string
{
    case Pending    = 'pending';
    case InProgress = 'in_progress';
    case Done       = 'done';
    case Failed     = 'failed';
}
