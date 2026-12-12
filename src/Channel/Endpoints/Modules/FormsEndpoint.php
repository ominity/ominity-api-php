<?php

declare(strict_types=1);

namespace Ominity\Api\Channel\Endpoints\Modules;

use Ominity\Api\Client\ApiException;
use Ominity\Api\Client\Endpoint;
use Ominity\Api\Client\RequestOptions;
use Ominity\Api\Client\Resource;

/**
 * The Forms module (`forms/…`): published forms and their submissions.
 */
final class FormsEndpoint extends Endpoint
{
    /**
     * A published form; `include=fields` gives its fields.
     *
     * @param array<string, mixed> $query
     * @throws ApiException
     */
    public function get(int|string $formId, array $query = [], ?RequestOptions $options = null): Resource
    {
        return $this->getResource($this->path('forms/%s', $formId), $query, $options);
    }

    /**
     * Submits the form (limited per visitor IP; the captcha is checked against that IP). The answers are not returned.
     *
     * @param array<string, mixed> $data The answers per field, and the captcha token when the form has one.
     * @throws ApiException
     */
    public function submit(int|string $formId, array $data, ?RequestOptions $options = null): Resource
    {
        return $this->postResource($this->path('forms/%s/submissions', $formId), $data, $options);
    }

    /**
     * A presigned upload for a file field, within the field's size and type limits. Upload the file to the answered
     * URL, then submit its reference with the form. Route contract §10.5 of channel-api-clients.md.
     *
     * @param array<string, mixed> $data E.g. `field`, `filename`, `contentType`, `size`.
     * @throws ApiException
     */
    public function createUpload(int|string $formId, array $data, ?RequestOptions $options = null): Resource
    {
        return $this->postResource($this->path('forms/%s/uploads', $formId), $data, $options);
    }
}
