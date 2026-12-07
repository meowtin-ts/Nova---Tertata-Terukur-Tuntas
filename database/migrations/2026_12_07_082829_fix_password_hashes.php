<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Check if passwords are plaintext and hash them
        $users = DB::table('users')->get();
        foreach ($users as $user) {
            $password = $user->password;
            // If password not already hashed (doesn't start with $2y$)
            if ($password && !preg_match('/^\$2y\$\d{2}\$/', $password)) {
                DB::table('users')
                    ->where('id', $user->id)
                    ->update(['password' => Hash::make($password)]);
            }
        }
    }

    public function down(): void
    {
        // No rollback for security reasons
    }
};