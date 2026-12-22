<?php

namespace App\Enums;

enum DocumentStatus: string
{
    case Draft = 'draft';                                // загружен, ещё не обработан
    case Recognizing = 'recognizing';                    // OCR и классификация в очереди
    case AwaitingConfirmation = 'awaiting_confirmation'; // ждёт проверки реквизитов канцелярией
    case Registered = 'registered';
    case InExecution = 'in_execution';
    case Closed = 'closed';
}
