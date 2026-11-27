<?php

namespace Ominity\Api\Endpoints\Cms;

use Ominity\Api\Endpoints\EndpointAbstract;
use Ominity\Api\Exceptions\ApiException;
use Ominity\Api\Resources\Cms\PageComponent;
use Ominity\Api\Resources\Cms\PageComponentField;

class PageComponentFieldEndpoint extends EndpointAbstract
{
    /**
     * @var string
     */
    protected $resourcePath = "cms/pages/{pageId}/components/{pageComponentId}/fields";

    /**
     * @inheritDoc
     */
    protected function getResourceObject()
    {
        return new PageComponentField($this->client);
    }

    /**
     * Retrieve one field value of a page component.
     *
     * @param PageComponent $pageComponent
     * @param int $fieldId
     * @param array $parameters
     * @return PageComponentField
     *
     * @throws ApiException
     */
    public function getFor(PageComponent $pageComponent, $fieldId, array $parameters = [])
    {
        return $this->getForId($pageComponent->pageId, $pageComponent->id, $fieldId, $parameters);
    }

    /**
     * Retrieve one field value of a page component, by IDs.
     *
     * Only fields of a published component (nested in published components) are found, as the
     * page's `content` include shows them. A dynamic zone's value lists its published components.
     *
     * @param int $pageId
     * @param int $pageComponentId
     * @param int $fieldId The page component field ID (`id` of the field value, not of the component field).
     * @param array $parameters
     * @return PageComponentField
     *
     * @throws ApiException
     */
    public function getForId($pageId, $pageComponentId, $fieldId, array $parameters = [])
    {
        $this->setPathVariables(['pageId' => $pageId, 'pageComponentId' => $pageComponentId]);

        return parent::rest_read($fieldId, $parameters);
    }
}
