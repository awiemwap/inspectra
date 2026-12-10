<?php
namespace App\Console\Commands;
use App\Models\User;
use Illuminate\Console\Command;
class SetSuperAdmin extends Command {
    protected $signature = 'inspectra:super-admin {email} {--revoke}';
    protected $description = 'Grant or revoke platform administrator access';
    public function handle(): int {
        $user = User::where('email', $this->argument('email'))->first();
        if (!$user) { $this->error('User not found.'); return self::FAILURE; }
        $grant = !$this->option('revoke');
        if (!$this->confirm(($grant ? 'Grant' : 'Revoke').' platform access for '.$user->email.'?')) { return self::FAILURE; }
        $user->is_super_admin = $grant;
        $user->saveOrFail();
        $this->info('Platform access updated.');
        return self::SUCCESS;
    }
}
