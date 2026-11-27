<?php

namespace Ominity\Api\Endpoints\Cms;

use Ominity\Api\Resources\LazyCollection;
use Ominity\Api\Endpoints\CollectionEndpointAbstract;
use Ominity\Api\OminityApiClient;
use Ominity\Api\Resources\Cms\Page;
use Ominity\Api\Resources\Cms\PageComponent;
use Ominity\Api\Resources\Cms\PageComponentCollection;

class PageComponentEndpoint extends CollectionEndpointAbstract
{
    /**
     * @var string
     */
    protected $resourcePath = "cms/pages/{pageId}/components";

    /**
     * One field value of a page component.
     *
     * @var PageComponentFieldEndpoint
     */
    public PageComponentFieldEndpoint $fields;

    public function __construct(OminityApiClient $client)
    {
        parent::__construct($client);

        $this->fields = new PageComponentFieldEndpoint($client);
    }

    /**
     * @inheritDoc
     */
    protected function getResourceCollectionObject($count, $_links)
    {
        return new PageComponentCollection($this->client, $count, $_links);
    }

    /**
     * @inheritDoc
     */
    protected function getResourceObject()
    {
        return new PageComponent($this->client);
    }

    /**
     * Retrieve one published component of a specific Page, with its field values.
     *
     * @param Page $page
     * @param int $pageComponentId
     * @param array $parameters
     * @return PageComponent
     *
     * @throws \Ominity\Api\Exceptions\ApiException
     */
    public function getFor(Page $page, $pageComponentId, array $parameters = [])
    {
        return $this->getForId($page->id, $pageComponentId, $parameters);
    }

    /**
     * Retrieve one published component of a specific Page ID, with its field values.
     *
     * Components nested in a dynamic zone are found when every component they are nested in is
     * published too, as the page's `content` include renders them. Drafts and scheduled
     * components are a 404.
     *
     * @param int $pageId
     * @param int $pageComponentId
     * @param array $parameters
     * @return PageComponent
     *
     * @throws \Ominity\Api\Exceptions\ApiException
     */
    public function getForId($pageId, $pageComponentId, array $parameters = [])
    {
        $this->setPathVariables(['pageId' => $pageId]);

        return parent::rest_read($pageComponentId, $parameters);
    }

    /**
     * List the components for a specific Page.
     *
     * @param Page $page
     * @param array $parameters
     * @return PageComponentCollection|\Ominity\Api\Resources\BaseCollection
     *
     * @throws \Ominity\Api\Exceptions\ApiException
     */
    public function listFor(Page $page, array $parameters = [])
    {
        return $this->listForId($page->id, $parameters);
    }

    /**
     * Create an iterator for iterating over page components for the given page retrieved from Ominity.
     *
     * @param Page $page
     * @param array $parameters
     * @param bool $iterateBackwards Set to true for reverse order iteration (default is false).
     *
     * @return LazyCollection
     */
    public function iteratorFor(Page $page, array $parameters = [], bool $iterateBackwards = false): LazyCollection
    {
        return $this->iteratorForId($page->id, $parameters, $iterateBackwards);
    }

    /**
     * List the components for a specific Page ID.
     *
     * @param string $pageId
     * @param array $parameters
     * @return PageComponentCollection|\Ominity\Api\Resources\BaseCollection
     *
     * @throws \Ominity\Api\Exceptions\ApiException
     */
    public function listForId(int $pageId, array $parameters = [])
    {
        $this->setPathVariables(['pageId' => $pageId]);

        return parent::rest_list(null, null, $parameters);
    }

    /**
     * Create an iterator for iterating over page components for the given page id retrieved from Ominity.
     *
     * @param string $pageId
     * @param array $parameters
     * @param bool $iterateBackwards Set to true for reverse order iteration (default is false).
     *
     * @return LazyCollection
     */
    public function iteratorForId(int $pageId, array $parameters = [], bool $iterateBackwards = false): LazyCollection
    {
        $this->setPathVariables(['pageId' => $pageId]);

        return $this->rest_iterator(null, null, $parameters, $iterateBackwards);
    }
}