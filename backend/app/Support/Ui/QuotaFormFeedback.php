<?php

namespace App\Support\Ui;

use Filament\Notifications\Notification;
use Illuminate\Validation\ValidationException;

final class QuotaFormFeedback
{
    public static function run(callable $write): mixed
    {
        try {
            return $write();
        } catch (ValidationException $exception) {
            if (isset($exception->errors()['quota'])) {
                Notification::make()->title(__('core.validation_failed'))
                    ->body(implode(' ', $exception->errors()['quota']))->danger()->persistent()->send();
            }
            throw $exception;
        }
    }
}
