<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseBuilder;

/**
 * Server-side list pagination + search applied in SQL.
 */
class ListPager
{
    public const DEFAULT_PER_PAGE = 10;
    public const MAX_PER_PAGE     = 50;

    public int $page = 1;
    public int $perPage = self::DEFAULT_PER_PAGE;
    public int $offset = 0;
    public string $search = '';

    public static function fromRequest(?object $request = null): self
    {
        $request ??= service('request');
        $self          = new self();
        $self->page    = max(1, (int) $request->getGet('page'));
        $perPage       = (int) ($request->getGet('per_page') ?: self::DEFAULT_PER_PAGE);
        $self->perPage = min(self::MAX_PER_PAGE, max(5, $perPage));
        $self->offset  = ($self->page - 1) * $self->perPage;
        $search        = trim((string) $request->getGet('q'));
        if (mb_strlen($search) > 120) {
            $search = mb_substr($search, 0, 120);
        }
        $self->search = $search;

        return $self;
    }

    public static function firstPage(int $perPage = self::DEFAULT_PER_PAGE): self
    {
        $self          = new self();
        $self->page    = 1;
        $self->perPage = min(self::MAX_PER_PAGE, max(5, $perPage));
        $self->offset  = 0;
        $self->search  = '';

        return $self;
    }

    public function limitSql(): string
    {
        return ' LIMIT ' . $this->perPage . ' OFFSET ' . $this->offset;
    }

    /**
     * @param list<string> $columns Qualified SQL columns (no user input).
     * @param list<mixed>  $params
     * @return array{sql:string,params:list<mixed>}
     */
    public function searchClause(array $columns, array $params = []): array
    {
        if ($this->search === '' || $columns === []) {
            return ['sql' => '', 'params' => $params];
        }

        $like    = $this->likeNeedle();
        $parts   = [];
        foreach ($columns as $column) {
            $parts[]  = $column . " ILIKE ? ESCAPE '\\'";
            $params[] = $like;
        }

        return [
            'sql'    => ' AND (' . implode(' OR ', $parts) . ')',
            'params' => $params,
        ];
    }

    /**
     * Escaped ILIKE needle for the current search term (including % wildcards).
     */
    public function likeNeedle(): string
    {
        return '%' . $this->escapeLike($this->search) . '%';
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @return array{items:list<array<string, mixed>>,total:int,page:int,per_page:int,pages:int,q:string}
     */
    public function pack(array $rows, int $total): array
    {
        $pages = max(1, (int) ceil(max(0, $total) / $this->perPage));
        if ($this->page > $pages) {
            $this->page   = $pages;
            $this->offset = ($this->page - 1) * $this->perPage;
        }

        return [
            'items'    => $rows,
            'total'    => max(0, $total),
            'page'     => $this->page,
            'per_page' => $this->perPage,
            'pages'    => $pages,
            'q'        => $this->search,
        ];
    }

    /**
     * @return array{items:list<array<string, mixed>>,total:int,page:int,per_page:int,pages:int,q:string}
     */
    public static function empty(): array
    {
        return [
            'items'    => [],
            'total'    => 0,
            'page'     => 1,
            'per_page' => self::DEFAULT_PER_PAGE,
            'pages'    => 1,
            'q'        => '',
        ];
    }

    /**
     * @param array{items:list<array<string, mixed>>,total:int,page:int,per_page:int,pages:int,q:string} $page
     * @return array{items:list<array<string, mixed>>,total:int,page:int,per_page:int,pages:int,q:string}
     */
    public static function mapItems(array $page, callable $mapper): array
    {
        $items = $page['items'] ?? [];
        if (! is_array($items)) {
            $items = [];
        }
        $page['items'] = array_map($mapper, $items);

        return $page;
    }

    /**
     * Paginate a Query Builder that already has select/join/where/order.
     *
     * @return array{items:list<array<string, mixed>>,total:int,page:int,per_page:int,pages:int,q:string}
     */
    public function paginateBuilder(BaseBuilder $builder): array
    {
        try {
            $total = (int) $builder->countAllResults(false);
            $rows  = $builder->limit($this->perPage, $this->offset)->get()->getResultArray();
        } catch (\Throwable $e) {
            log_message('error', 'List pagination failed: {message}', ['message' => $e->getMessage()]);

            return self::empty();
        }

        return $this->pack($rows, $total);
    }

    /**
     * Paginate a raw SELECT (without LIMIT). $selectSql must be a complete SELECT.
     * Pass $countSql when the SELECT list has correlated subqueries/aggregations
     * that must not run for every matching row.
     *
     * @param list<mixed> $params
     * @return array{items:list<array<string, mixed>>,total:int,page:int,per_page:int,pages:int,q:string}
     */
    public function paginateSql(string $selectSql, array $params, string $orderSql = '', ?string $countSql = null): array
    {
        $db = db_connect();

        try {
            if ($countSql === null || $countSql === '') {
                if (preg_match('/\n\s*FROM\s/i', $selectSql, $m, PREG_OFFSET_CAPTURE)) {
                    $countSql = 'SELECT COUNT(*)::int AS total ' . substr($selectSql, (int) $m[0][1]);
                }
            }
            if ($countSql !== null && $countSql !== '') {
                $count = $db->query($countSql, $params)->getRowArray();
            } else {
                $count = $db->query(
                    'SELECT COUNT(*)::int AS total FROM (' . $selectSql . ') AS list_src',
                    $params
                )->getRowArray();
            }
            $total = (int) ($count['total'] ?? 0);
            $rows  = $db->query($selectSql . ' ' . $orderSql . $this->limitSql(), $params)->getResultArray();
        } catch (\Throwable $e) {
            log_message('error', 'List pagination failed: {message}', ['message' => $e->getMessage()]);

            return self::empty();
        }

        return $this->pack($rows, $total);
    }

    /**
     * Paginate FROM/WHERE once: cheap COUNT(*) plus a limited SELECT list.
     *
     * @param list<mixed> $params
     * @return array{items:list<array<string, mixed>>,total:int,page:int,per_page:int,pages:int,q:string}
     */
    public function paginateFromWhere(string $selectList, string $fromWhereSql, array $params, string $orderSql): array
    {
        return $this->paginateSql(
            'SELECT ' . $selectList . ' ' . $fromWhereSql,
            $params,
            $orderSql,
            'SELECT COUNT(*)::int AS total ' . $fromWhereSql
        );
    }

    /**
     * Apply ILIKE search to a query builder.
     *
     * @param list<string> $columns
     */
    public function applyBuilderSearch(BaseBuilder $builder, array $columns): void
    {
        if ($this->search === '' || $columns === []) {
            return;
        }

        $builder->groupStart();
        foreach ($columns as $i => $column) {
            if ($i === 0) {
                $builder->like($column, $this->search, 'both', true, true);
            } else {
                $builder->orLike($column, $this->search, 'both', true, true);
            }
        }
        $builder->groupEnd();
    }

    private function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }
}
