<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateTranslatesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('translates', function (Blueprint $table) {
            $table->bigIncrements('id')->index();
            $table->string('lang', 8); // ->notNullable();
            $table->string('column', 32); // ->notNullable();
            $table->string('value', 510)->nullable();

            // $table->unsignedBigInteger('product_id')->nullable();
            // $table->foreign('product_id')->references('id')->on('products')->onDelete('cascade');
            $table->foreignId('product_id')->nullable()->constrained()->cascadeOnDelete();

            //$table->unique(['lang', 'column', 'menu_id', 'page_id', 'image_id', 'product_id'], 'translates_index_unique');
            // 261207 - changed unique index to separate unique indexes for each foreign key to avoid conflicts when multiple foreign keys are null
            $table->unique(['lang', 'column', 'menu_id'], 'translates_unique_menu');
            $table->unique(['lang', 'column', 'page_id'], 'translates_unique_page');
            $table->unique(['lang', 'column', 'image_id'], 'translates_unique_image');
            $table->unique(['lang', 'column', 'product_id'], 'translates_unique_product');            


            // $table->dropUnique('translates_lang_column_menu_id_page_id_image_id_unique');

            // $table->unsignedBigInteger('menu_id')->nullable();
            // $table->foreign('menu_id')->references('id')->on('menus')->onDelete('cascade');
            $table->foreignId('menu_id')->nullable()->constrained()->cascadeOnDelete();

            // $table->unsignedBigInteger('page_id')->nullable();
            // $table->foreign('page_id')->references('id')->on('pages')->onDelete('cascade');
            $table->foreignId('page_id')->nullable()->constrained()->cascadeOnDelete();

            // $table->unsignedBigInteger('image_id')->nullable();
            // $table->foreign('image_id')->references('id')->on('images')->onDelete('cascade');
            $table->foreignId('image_id')->nullable()->constrained()->cascadeOnDelete();

            // $table->unique(['lang', 'column', 'menu_id', 'page_id', 'image_id' ]);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('translates');
    }
}
