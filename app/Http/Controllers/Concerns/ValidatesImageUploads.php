<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Http\Request;

/**
 * Guards image-upload validation so a missing/empty file field can never blow up
 * the request.
 *
 * Why this exists:
 *  - Laravel's `image` and `mimes` rules ask Symfony to guess a file's MIME
 *    type, which requires the PHP `fileinfo` extension. If `fileinfo` is not
 *    loaded, Symfony throws `Mime\Exception\LogicException`, and because that
 *    happens *inside* validation (before it can fail politely) the user gets a
 *    500 page instead of a readable validation message.
 *  - Inertia forms that use `forceFormData` (any form with a file input) submit
 *    the empty string for a file input the user never touched. `nullable` only
 *    skips `null`, so the `image` rule still ran.
 *
 * Applying the rules only when a real file has actually been uploaded means an
 * empty/absent field is ignored entirely and never reaches the MIME guesser.
 */
trait ValidatesImageUploads
{
    /**
     * Build the validation rules for an optional image field.
     *
     * Returns an empty array when no file was uploaded, so it can be merged
     * straight into a rules array without leaving anything to validate.
     *
     * @param  array<int, string>  $mimes  Allowed extensions (no dots).
     * @return array<string, array<int, string>>
     */
    protected function imageRules(
        Request $request,
        string $field = 'image',
        array $mimes = ['jpg', 'jpeg', 'png', 'webp'],
        int $maxKilobytes = 4096,
    ): array {
        if (! $request->hasFile($field)) {
            return [];
        }

        return [
            $field => ['nullable', 'image', 'mimes:'.implode(',', $mimes), 'max:'.$maxKilobytes],
        ];
    }
}
