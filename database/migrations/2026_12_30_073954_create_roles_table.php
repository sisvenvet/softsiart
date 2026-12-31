<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('slug')->unique();
            $table->timestamps();
        });

        $roles = [
            'backend' => 'Backend',
            'frontend' => 'Frontend',
            'qa' => 'QA',
            'designer' => 'Designer',
            'project_manager' => 'Project manager',
            'product_manager' => 'Product manager',
            'data_scientist' => 'Data scientist',
            'owner' => 'Owner',
        ];

        foreach ($roles as $slug => $name) {
            DB::table('roles')->insert([
                'name' => $name,
                'slug' => $slug,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('roles');
    }
};
