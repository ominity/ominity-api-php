<?php

declare(strict_types=1);

namespace Ominity\Api\Channel\Endpoints\Modules;

use Ominity\Api\Client\ApiException;
use Ominity\Api\Client\Endpoint;
use Ominity\Api\Client\RequestOptions;
use Ominity\Api\Client\Resource;

/**
 * The Forms module (`extensions/forms/…`): published forms, file uploads for them and submissions.
 *
 * A file field is answered in two steps: {@see createUpload()} gives a presigned URL, the file is `PUT` there with
 * the answered `headers`, and the submission carries {@see fileAnswer()} as the field's answer.
 */
final class FormsEndpoint extends Endpoint
{
    /**
     * A published form; `include=fields` gives its fields in order, with the captcha's public settings.
     *
     * @param array<string, mixed> $query
     * @throws ApiException
     */
    public function get(int|string $formId, array $query = [], ?RequestOptions $options = null): Resource
    {
        return $this->getResource($this->path('extensions/forms/%s', $formId), $query, $options);
    }

    /**
     * Submits the form (201) with the answers by field name. A form with a captcha needs its token. Submissions are
     * limited per visitor IP address (the captcha is checked against it) and belong to the signed-in user only.
     *
     * @param array<string, mixed> $answers Field name => answer; a file field's answer is {@see fileAnswer()}.
     * @throws ApiException
     */
    public function submit(int|string $formId, array $answers, ?string $recaptchaToken = null, ?RequestOptions $options = null): Resource
    {
        return $this->postResource($this->path('extensions/forms/%s/submissions', $formId), array_filter([
            'data' => $answers,
            'recaptchaToken' => $recaptchaToken,
        ], fn (mixed $value): bool => $value !== null), $options);
    }

    /**
     * A presigned upload for a file field (201): `key`, `url`, `method` (`PUT`), `headers`, `expiresAt`, `field`,
     * `filename`, `mimeType` and `size`. `PUT` the file to `url` with `headers` before `expiresAt`. The field's rules
     * limit the size and types (10 MB and common documents and images when it has none, never more than 25 MB);
     * 30 uploads per hour per visitor IP address.
     *
     * @param string $field The name of a file field of the form.
     * @param int $size The file's size in bytes.
     * @throws ApiException
     */
    public function createUpload(int|string $formId, string $field, string $filename, string $mimeType, int $size, ?RequestOptions $options = null): Resource
    {
        return $this->postResource($this->path('extensions/forms/%s/uploads', $formId), [
            'field' => $field,
            'filename' => $filename,
            'mimeType' => $mimeType,
            'size' => $size,
        ], $options);
    }

    /**
     * The answer of a file field for {@see submit()}, from the answer of {@see createUpload()} once the file is
     * uploaded: `{key, filename, mimeType, size}`.
     *
     * @return array{key: string, filename: string, mimeType: string, size: int}
     */
    public static function fileAnswer(Resource $upload): array
    {
        $key = $upload->get('key');
        $filename = $upload->get('filename');
        $mimeType = $upload->get('mimeType');
        $size = $upload->get('size');

        if (! is_string($key) || ! is_string($filename) || ! is_string($mimeType) || ! is_numeric($size)) {
            throw new \UnexpectedValueException('The upload answer has no key, filename, mimeType and size.');
        }

        return ['key' => $key, 'filename' => $filename, 'mimeType' => $mimeType, 'size' => (int) $size];
    }
}
