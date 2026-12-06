<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('deployment_tbl', function (Blueprint $table) {
            $table->engine = 'InnoDB';

            $table->id('deployment_id');
            $table->unsignedBigInteger('spes_id');
            $table->unsignedBigInteger('availment_id');
            $table->unsignedBigInteger('org_id')->nullable();
            $table->unsignedBigInteger('spes_batch_id')->nullable();
            $table->string('position_title', 150)->nullable();
            $table->string('department', 100)->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->string('supervisor_name', 100)->nullable();
            $table->string('supervisor_contact', 20)->nullable();
            $table->text('work_schedule')->nullable();
            $table->enum('status', ['Undeployed', 'Deployed', 'Completed', 'Terminated']);
            $table->timestamps();

            $table->foreign('spes_id')->references('spes_id')->on('spes_tbl')->onDelete('cascade');
            $table->foreign('availment_id')->references('availment_id')->on('spes_availment_tbl')->onDelete('cascade');
            $table->foreign('org_id')->references('org_id')->on('organization_tbl')->onDelete('cascade');
            $table->foreign('spes_batch_id')->references('spes_batch_id')->on('spes_batch_tbl')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('deployment_tbl', function (Blueprint $table) {
            $table->dropForeign(['spes_id']);
            $table->dropForeign(['availment_id']);
            $table->dropForeign(['org_id']);
            $table->dropForeign(['spes_batch_id']);
        });

        Schema::dropIfExists('deployment_tbl');
    }
};
