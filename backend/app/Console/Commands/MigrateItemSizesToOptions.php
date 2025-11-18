<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class MigrateItemSizesToOptions extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:migrate-item-sizes-to-options';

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
    \App\Models\Item::with('options')->chunk(100, function($items){
        foreach($items as $item){
            foreach($item->options as $opt){
                // jika option kosong maka isi nilai item
                if(is_null($opt->capacity) && isset($item->capacity)){
                    $opt->capacity = $item->capacity;
                }
                if(is_null($opt->size_w) && isset($item->size_w)){
                    $opt->size_w = $item->size_w;
                }
                if(is_null($opt->size_h) && isset($item->size_h)){
                    $opt->size_h = $item->size_h;
                }
                $opt->save();
            }
        }
    });
    $this->info('Done migrating sizes.');
}

}
