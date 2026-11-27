<?php

namespace Tests\Ominity\Api\Endpoints;

use Ominity\Api\Exceptions\ApiException;
use Ominity\Api\Resources\Cms\PageComponent;
use Ominity\Api\Resources\Cms\PageComponentField;

class CmsAndGraphQLEndpointsTest extends EndpointTestCase
{
    public function testGetAPageComponent()
    {
        $client = $this->client($this->json('{"resource": "page_component", "id": 21, "pageId": 2, "componentId": 5, "fields": [{"resource": "page_component_field", "id": 31, "slug": "title", "type": "text", "value": "Hello"}], "_links": {}}'));

        $component = $client->cms->pageComponents->getForId(2, 21, ['include' => 'component']);

        $this->assertRequest('GET', 'cms/pages/2/components/21?include=component');
        $this->assertInstanceOf(PageComponent::class, $component);
        $this->assertSame('title', $component->fields()->get(31)->slug);
    }

    public function testGetAPageComponentField()
    {
        $client = $this->client($this->json('{"resource": "page_component_field", "id": 31, "slug": "title", "type": "text", "pageComponentId": 21, "componentFieldId": 8, "value": "Hello", "_links": {}}'));

        $field = $client->cms->pageComponents->fields->getForId(2, 21, 31);

        $this->assertRequest('GET', 'cms/pages/2/components/21/fields/31');
        $this->assertInstanceOf(PageComponentField::class, $field);
        $this->assertSame('Hello', $field->value);
    }

    public function testGraphQLQuery()
    {
        $client = $this->client($this->json('{"data": {"orders": {"nodes": [{"id": 1}]}}}'));

        $result = $client->graphql->query('query Orders($n: Int) { orders(first: $n) { nodes { id } } }', ['n' => 10], 'Orders');

        $this->assertRequest('POST', 'graphql', [
            'query' => 'query Orders($n: Int) { orders(first: $n) { nodes { id } } }',
            'variables' => ['n' => 10],
            'operationName' => 'Orders',
        ]);
        $this->assertSame(1, $result->data->orders->nodes[0]->id);
    }

    public function testGraphQLNeedsAQuery()
    {
        $this->expectException(ApiException::class);

        $this->client()->graphql->query('  ');
    }
}
