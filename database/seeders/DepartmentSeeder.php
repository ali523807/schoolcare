<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Department;
use App\Models\Tenant;
use App\Tenancy\TenantContext;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DepartmentSeeder extends Seeder
{
    public function run(): void
    {
        Tenant::query()->each(function (Tenant $tenant): void {
            app(TenantContext::class)->run($tenant, function (): void {
                $departments = collect(['Administration', 'Academics', 'IT Department', 'Maintenance', 'Transport', 'Student Welfare'])
                    ->mapWithKeys(fn (string $name) => [$name => Department::query()->firstOrCreate(['slug' => Str::slug($name)], ['name' => $name])]);
                $routing = ['Student Welfare' => 'Student Welfare', 'Infrastructure' => 'Maintenance', 'Transport' => 'Transport', 'Safety & Security' => 'Administration', 'Administration' => 'Administration'];
                foreach ($routing as $category => $department) {
                    Category::query()->where('name', $category)->update(['department_id' => $departments[$department]->id]);
                }
            });
        });
    }
}
