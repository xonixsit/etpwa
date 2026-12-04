<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class ResetStaffPassword extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:reset-staff-password';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $user = \App\Models\User::where('email', 'staff@etaxplanner.com')->first();

        if ($user) {
            $user->password = bcrypt('password');
            $user->save();
            $this->info("Password reset for {$user->email}");
        } else {
            $this->error('User not found');
        }
    }
}
