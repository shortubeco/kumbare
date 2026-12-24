<?php

namespace App\Models\Concerns;

/**
 * DATETIME kolonları saat dilimi bilgisi taşımaz; değerler her zaman
 * uygulamanın saat diliminde (Europe/Istanbul) yazılır.
 */
trait StoresLocalTime
{
    public function fromDateTime($value)
    {
        return empty($value)
            ? $value
            : $this->asDateTime($value)->setTimezone(config('app.timezone'))->format($this->getDateFormat());
    }
}
