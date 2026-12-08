<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class VerifyMember extends Command
{
    protected $signature = 'member:verify {mobile : 10-digit mobile number of the registered member} {--revoke : Remove verification instead}';

    protected $description = 'Verify (or un-verify) a registered family so it appears in the member directory';

    public function handle(): int
    {
        $mobile = substr(preg_replace('/\D/', '', $this->argument('mobile')), -10);
        $member = User::where('mobile', $mobile)->first()?->member;

        if (! $member) {
            $this->error("No registered member with mobile {$mobile}.");

            return self::FAILURE;
        }

        $member->update(['is_verified' => ! $this->option('revoke')]);
        $this->info($member->name . ($member->is_verified ? ' is now verified.' : ' is no longer verified.'));

        return self::SUCCESS;
    }
}
