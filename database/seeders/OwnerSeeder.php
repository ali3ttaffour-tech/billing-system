<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Illuminate\Support\Facades\Hash;

class OwnerSeeder extends Seeder
{
    public function run()
    {
    
        $ownerRole = Role::firstOrCreate(['name' => 'owner']);

      
      

     
       
        $owner = User::firstOrCreate(
            ['email' => 'ali3ttafour@gmail.com'],  
            [
                'name' => 'Ali_Tafour',
                'password' => Hash::make('12345678'), 
                'phone' => '0938743395',
                 
            ]
        );

       
        $owner->assignRole($ownerRole);

        $this->command->info('Owner user and role seeded successfully without institute association.');
    }
}
