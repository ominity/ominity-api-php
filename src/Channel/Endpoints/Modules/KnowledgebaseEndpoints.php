<?php

declare(strict_types=1);

namespace Ominity\Api\Channel\Endpoints\Modules;

use Ominity\Api\Client\ApiException;
use Ominity\Api\Client\BaseClient;
use Ominity\Api\Client\Endpoint;
use Ominity\Api\Client\Page;
use Ominity\Api\Client\ReadEndpoint;
use Ominity\Api\Client\RequestOptions;
use Ominity\Api\Client\Resource;

/**
 * The Knowledgebase module (`extensions/knowledgebase/…`): what the requester may read (the key's channel, the signed-in user
 * and their customers decide).
 */
final class KnowledgebaseEndpoints extends Endpoint
{
    public ReadEndpoint $articles;

    public ReadEndpoint $categories;

    public ReadEndpoint $tags;

    public function __construct(BaseClient $client)
    {
        parent::__construct($client);

        $this->articles = new ReadEndpoint($client, 'extensions/knowledgebase/articles', 'knowledgebaseArticles');
        $this->categories = new ReadEndpoint($client, 'extensions/knowledgebase/categories', 'knowledgebaseCategories');
        $this->tags = new ReadEndpoint($client, 'extensions/knowledgebase/tags', 'knowledgebaseTags');
    }

    /**
     * Feedback on an article (limited per visitor IP): `type` (e.g. `helpful`), `rating` (1 to 5, for `rating`) and
     * `comment`.
     *
     * @param array<string, mixed> $data E.g. `type`, `comment`.
     * @throws ApiException
     */
    public function sendFeedback(int|string $articleId, array $data, ?RequestOptions $options = null): Resource
    {
        return $this->postResource($this->path('extensions/knowledgebase/articles/%s/feedbacks', $articleId), $data, $options);
    }

    /**
     * The passages of readable articles that answer a question best (`knowledgebasePassages`).
     *
     * @param array<string, mixed> $query
     * @throws ApiException
     */
    public function passages(string $question, array $query = [], ?RequestOptions $options = null): Page
    {
        return $this->getPage('extensions/knowledgebase/passages', ['question' => $question] + $query, 'knowledgebasePassages', $options);
    }
}
