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
        $this->posts = new ReadEndpoint($client, 'blog/posts', 'blog_posts');
        $this->categories = new ReadEndpoint($client, 'blog/categories', 'blog_categories');
        $this->tags = new ReadEndpoint($client, 'blog/tags', 'blog_tags');
    }
}
