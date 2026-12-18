<?php

namespace App\Support;

use App\Models\Group;
use Closure;
use Illuminate\Support\Facades\DB;

/**
 * Uma mudança por vez em cada grupo. No SQLite quem serializa é o BEGIN IMMEDIATE
 * (config/database.php); o lockForUpdate vale para bancos com trava de linha.
 */
final class GroupTransaction
{
    /**
     * @template T
     *
     * @param  Closure(Group): T  $callback  recebe o grupo relido dentro da transação
     * @return T
     */
    public static function run(Group $group, Closure $callback): mixed
    {
        return DB::transaction(
            fn (): mixed => $callback(Group::query()->lockForUpdate()->findOrFail($group->id)),
        );
    }
}
