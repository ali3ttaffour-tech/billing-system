<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use App\Models\User;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void    
    {
       
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

       
       
        
        $roles = ['employee','admin','owner'];
         foreach ($roles as $role) {
             Role::firstOrCreate(['name' => $role]);
         }

        $permissions = collect([
               
           
              'manage owner',
               'manage admin',
                'manage employee','manage attendance',
                'manage courses','manage invoices',
                'manage courses schedule','manage students','manage teacher','manage payment upfront'


           
        ]);
       

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

       
        $ownerRole = Role::firstOrCreate(['name' => 'owner']);
        $adminRole = Role::firstOrCreate(['name' => 'admin']); 
        $employeeRole = Role::firstOrCreate(['name' => 'employee']); 

       
        $ownerRole->syncPermissions(Permission::all());

        $adminRole->syncPermissions([
            'manage admin',
            'manage courses','manage invoices',
            'manage courses schedule','manage students','manage teacher','manage payment upfront'
             
          
        ]);

        $employeeRole->syncPermissions([

         'manage employee','manage invoices',
         'manage courses','manage courses schedule','manage students','manage teacher','manage attendance'
                         
           
        ]);

        
        $owner = User::find(1);
        if ($owner && !$owner->hasRole('owner')) {
            $owner->assignRole('owner');
        }
    }
}
