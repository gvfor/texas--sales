<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateHolidayPackageDocumentsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('holiday_package_documents', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('holiday_package_id');
            $table->string('service_name');
            $table->string('document_path');
            $table->timestamps();

            $table->foreign('holiday_package_id')->references('id')->on('holiday_packages')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('holiday_package_documents');
    }
}
