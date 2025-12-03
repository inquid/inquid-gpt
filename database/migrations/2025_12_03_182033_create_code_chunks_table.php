<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('code_chunks', function (Blueprint $table) {
            $table->id();
            $table->string('project_path');  // absolute or canonical path
            $table->string('path');          // relative path inside project
            $table->unsignedInteger('start_line');
            $table->unsignedInteger('end_line');
            $table->longText('content');
            $table->json('embedding');       // float[] as JSON
            $table->timestamps();

            $table->index(['project_path', 'path']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('code_chunks');
    }
};

