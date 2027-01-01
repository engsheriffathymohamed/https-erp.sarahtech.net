<?php
namespace App\Providers;
use App\Hosted;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\DB;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {
        $sqlite=config('database.connections.sqlite');
        $root=Hosted::storageRoot();
        $sqlite['database']=$root.'/master.sqlite';
        config(['erp.root'=>$root]);
        config([
            'database.default'=>'sqlite','database.connections'=>['sqlite'=>$sqlite],
            'session.driver'=>'file','session.cookie'=>'__Host-sarahtech_erp_hosted',
            'session.path'=>'/','session.domain'=>null,'session.secure'=>true,
            'session.http_only'=>true,'session.same_site'=>'lax','session.encrypt'=>true,
            'cache.default'=>'file','queue.default'=>'sync','logging.default'=>'single',
            'app.timezone'=>'Africa/Cairo','app.asset_url'=>null,'app.previous_keys'=>[],
            'app.maintenance.driver'=>'file','hashing.driver'=>'bcrypt',
        ]);
    }

    public function boot(): void {
        date_default_timezone_set('Africa/Cairo');
        DB::prohibitDestructiveCommands();
        if (Hosted::ready()) Hosted::verify('master');
    }
}
