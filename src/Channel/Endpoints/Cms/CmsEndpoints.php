<?php

declare(strict_types=1);

namespace Ominity\Api\Channel\Endpoints\Cms;

use Ominity\Api\Client\BaseClient;
use Ominity\Api\Client\ReadEndpoint;

/**
 * Content on the Channel API (`cms/…`). Drafts show for a valid preview token (`setPreview()`).
 */
final class CmsEndpoints
{
    /**
     * Published pages; `include=content` gives the published components. Find one by path with
     * `filter[slug]=` or `$channel->cms->routes->resolve()`.
     */
    public ReadEndpoint $pages;

    /**
     * Menus; `include=rendered` gives the item tree in the visitor's language.
     */
    public ReadEndpoint $menus;

    public LayoutsEndpoint $layouts;

    public ContentEndpoint $content;

    public RoutesEndpoint $routes;

    public function __construct(BaseClient $client)
    {
        $this->pages = new ReadEndpoint($client, 'cms/pages', 'pages');
        $this->menus = new ReadEndpoint($client, 'cms/menus', 'menus');
        $this->layouts = new LayoutsEndpoint($client);
        $this->content = new ContentEndpoint($client);
        $this->routes = new RoutesEndpoint($client);
    }
}
