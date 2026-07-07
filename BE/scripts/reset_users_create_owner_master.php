<?php

require __DIR__.'/../vendor/autoload.php';

$app = require __DIR__.'/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\User;
use Illuminate\Support\Facades\DB;

DB::beginTransaction();

try {
    $driver = DB::getDriverName();

    if ($driver === 'mysql') {
        DB::statement('SET FOREIGN_KEY_CHECKS=0');
    }

    User::query()->delete();

    if ($driver === 'mysql') {
        DB::statement('SET FOREIGN_KEY_CHECKS=1');
    }

    $roleRow = DB::table('role')
        ->whereRaw('LOWER(name_role) = ?', ['owner master'])
        ->first();

    if (! $roleRow) {
        $roleId = DB::table('role')->insertGetId([
            'name_role' => 'Owner Master',
        ]);
    } else {
        $roleId = (int) $roleRow->id;
    }

    $user = User::create([
        'name' => 'Owner Master',
        'username' => 'ownermaster',
        'email' => 'ownermaster@example.com',
        'password' => bcrypt('om03092003'),
        'id_role' => $roleId,
    ]);

    DB::commit();

    echo "OK\n";
    echo 'deleted_all_users=1'.PHP_EOL;
    echo 'created_user_id='.$user->id.PHP_EOL;
    echo 'created_username='.$user->username.PHP_EOL;
    echo 'created_role=Owner Master'.PHP_EOL;
} catch (Throwable $e) {
    DB::rollBack();

    if (isset($driver) && $driver === 'mysql') {
        try {
            DB::statement('SET FOREIGN_KEY_CHECKS=1');
        } catch (Throwable $ignored) {
        }
    }

    fwrite(STDERR, 'ERROR: '.$e->getMessage().PHP_EOL);
    exit(1);
}
