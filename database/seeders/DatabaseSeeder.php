<?php
namespace Database\Seeders;
use App\Models\{Agenda, User};
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
class DatabaseSeeder extends Seeder {
    public function run(): void {
        $admin=User::firstOrCreate(['email'=>'admin@sekolah.sch.id'],['name'=>'Administrator','nip'=>'ADM001','password'=>Hash::make('password123'),'role'=>'admin']);
        $guru=User::firstOrCreate(['email'=>'guru@sekolah.sch.id'],['name'=>'Budi Santoso','nip'=>'GURU001','password'=>Hash::make('password123'),'role'=>'guru']);
        Agenda::firstOrCreate(['title'=>'Rapat Penyusunan Kurikulum'],['date'=>now()->addDays(5)->toDateString(),'date_end'=>now()->addDays(5)->toDateString(),'time_start'=>'09:00','time_end'=>'11:00','location'=>'Ruang Rapat','description'=>'Koordinasi penyusunan agenda pembelajaran semester baru.','category'=>'rapat','status'=>'akan_datang','created_by'=>$admin->id]);
        Agenda::firstOrCreate(['title'=>'Workshop Projek P5'],['date'=>now()->addDays(10)->toDateString(),'date_end'=>now()->addDays(12)->toDateString(),'time_start'=>'08:00','time_end'=>'15:00','location'=>'Aula Sekolah','description'=>'Pelatihan penguatan projek profil pelajar Pancasila.','category'=>'akademik','status'=>'akan_datang','link'=>'https://docs.google.com/document/d/1p5-workshop-proyek','created_by'=>$guru->id]);
    }
}
