<?php

namespace App\Concerns;

use Carbon\Exceptions\InvalidFormatException;
use Illuminate\Support\Facades\Date;

/**
 * For form requests: store the moment the user picked, whatever timezone their browser is in.
 */
trait NormalizesDateTimeInput
{
    /**
     * Convert date-times sent with an offset (ISO 8601 from the browser) to the application timezone.
     *
     * Values without an offset are read in the application timezone, so they are kept as they are.
     * Unparsable values are left for the `date` rule to reject.
     *
     * @param  list<string>  $keys
     */
    protected function normalizeDateTimes(array $keys): void
    {
        $normalized = [];

        foreach ($keys as $key) {
            $value = $this->input($key);

            if (! is_string($value) || trim($value) === '') {
                continue;
            }

            try {
                $normalized[$key] = Date::parse($value)->setTimezone(config('app.timezone'))->format('Y-m-d H:i:s');
            } catch (InvalidFormatException) {
                continue;
            }
        }

        $this->merge($normalized);
    }
}
