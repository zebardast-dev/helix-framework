<?php

namespace Helix\Tests\Query;

use Helix\Query\QueryBuilder;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

class QueryBuilderTest extends TestCase
{
    public function test_it_defaults_to_published_posts(): void
    {
        $this->assertSame(['post_status' => 'publish'], $this->build(new QueryBuilder()));
    }

    public function test_it_builds_the_common_arguments(): void
    {
        $args = $this->build(
            (new QueryBuilder())->postType('product')->id(12)->slug('My Post')->limit(5)
        );

        $this->assertSame('product', $args['post_type']);
        $this->assertSame(12, $args['p']);
        $this->assertSame('my-post', $args['name']);
        $this->assertSame(5, $args['posts_per_page']);
    }

    public static function orderByFallbacks(): array
    {
        return [
            'unknown field falls back'     => ['post_password', 'DESC', 'date', 'DESC'],
            'injection attempt falls back' => ['date, (SELECT 1)', 'DESC', 'date', 'DESC'],
            'allowed field is kept'        => ['menu_order', 'asc', 'menu_order', 'ASC'],
            'unknown direction falls back' => ['title', 'sideways', 'title', 'DESC'],
        ];
    }

    #[DataProvider('orderByFallbacks')]
    public function test_it_constrains_ordering(string $field, string $direction, string $expectedField, string $expectedDirection): void
    {
        $args = $this->build((new QueryBuilder())->orderBy($field, $direction));

        $this->assertSame($expectedField, $args['orderby']);
        $this->assertSame($expectedDirection, $args['order']);
    }

    public function test_it_clamps_paging_arguments(): void
    {
        $this->assertSame(1, $this->build((new QueryBuilder())->limit(0))['posts_per_page']);
        $this->assertSame(-1, $this->build((new QueryBuilder())->limit(-1))['posts_per_page']);
        $this->assertSame(0, $this->build((new QueryBuilder())->offset(-10))['offset']);
        $this->assertSame(1, $this->build((new QueryBuilder())->page(-3))['paged']);
    }

    public function test_an_offset_clears_a_previously_set_page(): void
    {
        $args = $this->build((new QueryBuilder())->page(4)->offset(10));

        $this->assertArrayNotHasKey('paged', $args);
        $this->assertSame(10, $args['offset']);
    }

    public function test_it_builds_a_meta_query_with_a_relation(): void
    {
        $args = $this->build(
            (new QueryBuilder())->meta('_price', 10, '>')->meta('_sku', 'abc')->metaRelation('or')
        );

        $this->assertSame('OR', $args['meta_query']['relation']);
        $this->assertSame(['key' => '_price', 'value' => 10, 'compare' => '>'], $args['meta_query'][0]);
        $this->assertSame(['key' => '_sku', 'value' => 'abc', 'compare' => '='], $args['meta_query'][1]);
    }

    public function test_it_builds_a_taxonomy_query_and_constrains_the_field(): void
    {
        $args = $this->build(
            (new QueryBuilder())->taxonomy('product_cat', 'shoes', 'slug')->taxonomy('product_tag', 5, 'bogus')
        );

        $this->assertSame('AND', $args['tax_query']['relation']);
        $this->assertSame('slug', $args['tax_query'][0]['field']);
        $this->assertSame(['shoes'], $args['tax_query'][0]['terms']);
        $this->assertSame('term_id', $args['tax_query'][1]['field']);
        $this->assertSame([5], $args['tax_query'][1]['terms']);
    }

    public function test_an_invalid_relation_falls_back_to_and(): void
    {
        $args = $this->build((new QueryBuilder())->meta('_a', 1)->metaRelation('XOR'));

        $this->assertSame('AND', $args['meta_query']['relation']);
    }

    public function test_it_omits_empty_meta_and_tax_queries(): void
    {
        $args = $this->build((new QueryBuilder())->postType('post'));

        $this->assertArrayNotHasKey('meta_query', $args);
        $this->assertArrayNotHasKey('tax_query', $args);
    }

    private function build(QueryBuilder $builder): array
    {
        return (new ReflectionMethod(QueryBuilder::class, 'build'))->invoke($builder);
    }
}
