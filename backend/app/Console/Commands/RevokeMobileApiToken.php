<?php
namespace App\Console\Commands;

use App\Services\Api\ApiTokens;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

final class RevokeMobileApiToken extends Command
{
    protected $signature='inspectra:api:revoke {token-id} {--confirm}';
    protected $description='Emergency revoke one API device by public token ID (never the bearer secret)';
    public function handle(): int
    {
        $id=$this->argument('token-id');
        if(!$this->option('confirm')||!is_string($id)||!preg_match('/\A[0-7][0-9A-HJKMNP-TV-Z]{25}\z/i',$id)){
            $this->error('Provide the exact token ID and --confirm.');return self::FAILURE;
        }
        $row=DB::table('mobile_api_tokens')->where('id',$id)->first();
        if(!$row){$this->error('Token ID not found.');return self::FAILURE;}
        DB::table('mobile_api_tokens')->where('id',$id)->whereNull('revoked_at')->update(['revoked_at'=>ApiTokens::now()]);
        $this->info('Token revoked.');return self::SUCCESS;
    }
}
