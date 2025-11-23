<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use App\Models\Item;
use App\Models\ItemOption;
use App\Models\Banner;
use App\Models\Post;
use App\Models\Page;

class DemoContentSeeder extends Seeder
{
    public function run(): void
    {
        // ITEMS
        $items = [
            ['name'=>'Lapangan Futsal','slug'=>'lapangan-futsal','show_in_menu'=>1,'slot_start'=>'08:00:00','slot_end'=>'22:00:00','slot_interval'=>60,'image_url'=>'https://picsum.photos/id/1011/1200/600'],
            ['name'=>'Lapangan Tenis','slug'=>'lapangan-tenis','show_in_menu'=>1,'slot_start'=>'08:00:00','slot_end'=>'22:00:00','slot_interval'=>60,'image_url'=>'https://picsum.photos/id/1021/1200/600'],
            ['name'=>'Gedung Serbaguna','slug'=>'gedung','show_in_menu'=>1,'slot_start'=>'08:00:00','slot_end'=>'22:00:00','slot_interval'=>60,'image_url'=>'https://picsum.photos/id/1031/1200/600'],
        ];
        foreach ($items as $row) {
            $item = Item::updateOrCreate(['slug'=>$row['slug']], $row);

            // OPTIONS
            if ($item->slug==='lapangan-futsal') {
                foreach (['Lapangan 1','Lapangan 2','Lapangan 3'] as $opt) {
                    ItemOption::updateOrCreate(
                    ['item_id' => $item->id, 'name' => $opt],
                    [
                    'gallery' => json_encode([]),
                    'meta'    => json_encode([])
                    ]
                );
                }
            }
            if ($item->slug==='lapangan-tenis') {
                foreach (['Court A','Court B'] as $opt) {
                    ItemOption::updateOrCreate(
                    ['item_id' => $item->id, 'name' => $opt],
                    [
                    'gallery' => json_encode([]),
                    'meta'    => json_encode([])
                    ]
                );
                }
            }
            if ($item->slug==='gedung') {
                foreach (['Gedung Mawar','Gedung Melati','Gedung Soka'] as $opt) {
                    ItemOption::updateOrCreate(
                    ['item_id' => $item->id, 'name' => $opt],
                    [
                    'gallery' => json_encode([]),
                    'meta'    => json_encode([])
                    ]
                );
                }
            }
        }

        // BANNERS
        Banner::updateOrCreate(['title'=>'Promo Spesial Akhir Tahun'], 
[
            'image_url'=>'https://picsum.photos/id/1043/1600/600',
            'is_active'=>true, 'sort_order'=>1
        ]);
        Banner::updateOrCreate(['title'=>'Booking Lapangan dengan Mudah'], [
            'image_url'=>'https://picsum.photos/id/1069/1600/600',
            'is_active'=>true, 'sort_order'=>2
        ]);

        // POSTS
        Post::updateOrCreate(['slug'=>'grand-opening'], [
            'title'=>'Grand Opening PrimaBook',
            'body'=>'<p>Kami resmi meluncurkan platform booking fasilitas olahraga dan gedung!</p>',
            'published_at' => now()
        ]);

        // PAGES
        Page::updateOrCreate(['key_slug'=>'about'], [
            'title'=>'Tentang Kami',
            'body'=>'<p>PrimaBook membantu Anda melakukan pemesanan fasilitas dengan cepat dan mudah.</p>'
        ]);
        Page::updateOrCreate(['key_slug'=>'visi-misi'], [
            'title'=>'Visi & Misi',
            'body'=>'<p>Visi: Memberikan kemudahan layanan booking. Misi: Transparan, cepat, dan terpercaya.</p>'
        ]);
    }
}
