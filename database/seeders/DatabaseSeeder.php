<?php

namespace Database\Seeders;

use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
// $roles = ['employee', 'admin', 'owner'];
//         foreach ($roles as $role) {
//             Role::firstOrCreate(['name' => $role]);
//         }
    
//         $permissions = collect([
//             'get_all'
//         ])->flatMap(function ($item) {
//             return ["c-$item", "r-$item", "u-$item", "d-$item"];
//         })->toArray();
    
//         foreach ($permissions as $permission) {
//             Permission::firstOrCreate(['name' => $permission]);
//         }

//         $owner = User::firstOrCreate(
//                     ['email' => 'ali3ttafour@gmail.com'],  
//                     [
//                         'name' => 'Ali_Tafour',
//                         'password' => Hash::make('12345678'), 
//                         'phone' => '0938743395',
                        
//                     ]
//          );

//          $owner->assignRole('owner');
//         $owner->syncPermissions($permissions);


//    $this->call(OwnerSeeder::class);
     $this->call(RolesAndPermissionsSeeder::class);
 $this->call(OwnerSeeder::class);



/*
        // User::factory(10)->create();

        User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);*/
    }
}
