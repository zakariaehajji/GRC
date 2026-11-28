<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class QueryHelpers
{
    public static function whereLike(Builder $query, string $column, string $term): Builder
    {
        $driver = DB::connection()->getDriverName();

        if ($driver === 'pgsql') {
            return $query->where($column, 'ilike', $term);
        }

        return $query->whereRaw('LOWER('.$column.') LIKE ?', [mb_strtolower($term)]);
    }

    public static function orWhereLike(Builder $query, string $column, string $term): Builder
    {
        $driver = DB::connection()->getDriverName();

        if ($driver === 'pgsql') {
            return $query->orWhere($column, 'ilike', $term);
        }

        return $query->orWhereRaw('LOWER('.$column.') LIKE ?', [mb_strtolower($term)]);
    }
}
