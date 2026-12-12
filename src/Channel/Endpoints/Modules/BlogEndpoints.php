<?php

declare(strict_types=1);

namespace Ominity\Api\Channel\Endpoints\Modules;

use Ominity\Api\Client\BaseClient;
use Ominity\Api\Client\ReadEndpoint;

/**
 * The Blog module (`blog/…`): published posts, visible categories and tags.
 */
final class BlogEndpoints
{
    public ReadEndpoint $posts;

    public ReadEndpoint $categories;

    public ReadEndpoint $tags;

    public function __construct(BaseClient $client)
    {
        $this->posts = new ReadEndpoint($client, 'blog/posts', 'blogPosts');
        $this->categories = new ReadEndpoint($client, 'blog/categories', 'blogCategories');
        $this->tags = new ReadEndpoint($client, 'blog/tags', 'blogTags');
    }
}
