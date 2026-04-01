<?php
/**
 * Tests: Installer & TranslationEngine
 *
 * @package AiMultilingualTranslator\Tests
 */

declare(strict_types=1);

use AiMultilingualTranslator\Installer;
use AiMultilingualTranslator\Languages;
use AiMultilingualTranslator\TranslationEngine;

/**
 * Class Test_Installer
 */
class Test_Installer extends WP_UnitTestCase {

    public function test_table_is_created_on_activation(): void {
        global $wpdb;

        Installer::activate();

        $table  = $wpdb->prefix . 'ai_translations';
        $exists = $wpdb->get_var( "SHOW TABLES LIKE '{$table}'" );

        $this->assertSame( $table, $exists, 'Translation table should exist after activation.' );
    }

    public function test_default_options_set(): void {
        Installer::activate();

        $this->assertSame( 'en', get_option( 'aimt_base_language' ) );
        $this->assertContains( 'sw', (array) get_option( 'aimt_enabled_languages' ) );
        $this->assertSame( 'no', get_option( 'aimt_auto_translate' ) );
    }
}

/**
 * Class Test_Languages
 */
class Test_Languages extends WP_UnitTestCase {

    public function test_kiswahili_included_by_default(): void {
        $all = Languages::get_all();
        $this->assertArrayHasKey( 'sw', $all );
        $this->assertSame( 'Kiswahili', $all['sw']['name'] );
    }

    public function test_arabic_is_rtl(): void {
        $this->assertTrue( Languages::is_rtl( 'ar' ) );
    }

    public function test_english_is_not_rtl(): void {
        $this->assertFalse( Languages::is_rtl( 'en' ) );
    }

    public function test_get_enabled_returns_only_active_langs(): void {
        update_option( 'aimt_enabled_languages', [ 'en', 'sw', 'fr' ] );
        $enabled = Languages::get_enabled();

        $this->assertArrayHasKey( 'en', $enabled );
        $this->assertArrayHasKey( 'sw', $enabled );
        $this->assertArrayHasKey( 'fr', $enabled );
        $this->assertArrayNotHasKey( 'es', $enabled );
    }

    public function test_custom_language_merged(): void {
        update_option( 'aimt_custom_languages', [ 'yo' => 'Yoruba' ] );
        $all = Languages::get_all();

        $this->assertArrayHasKey( 'yo', $all );
        $this->assertSame( 'Yoruba', $all['yo']['name'] );
    }
}

/**
 * Class Test_TranslationEngine
 */
class Test_TranslationEngine extends WP_UnitTestCase {

    private TranslationEngine $engine;
    private int $post_id;

    public function setUp(): void {
        parent::setUp();
        Installer::create_table();
        $this->engine  = new TranslationEngine();
        $this->post_id = $this->factory->post->create( [
            'post_title'   => 'Hello World',
            'post_content' => '<p>Test content.</p>',
            'post_status'  => 'publish',
        ] );
    }

    public function test_save_and_retrieve_translation(): void {
        $this->engine->save_translation( $this->post_id, 'sw', 'post_title', 'Habari Dunia' );
        $result = $this->engine->get_translation( $this->post_id, 'sw', 'post_title' );

        $this->assertSame( 'Habari Dunia', $result );
    }

    public function test_translation_exists_returns_true(): void {
        $this->engine->save_translation( $this->post_id, 'fr', 'post_title', 'Bonjour le monde' );
        $this->assertTrue( $this->engine->translation_exists( $this->post_id, 'fr', 'post_title' ) );
    }

    public function test_translation_exists_returns_false_when_missing(): void {
        $this->assertFalse( $this->engine->translation_exists( $this->post_id, 'es', 'post_title' ) );
    }

    public function test_delete_post_translations(): void {
        $this->engine->save_translation( $this->post_id, 'sw', 'post_title', 'Habari Dunia' );
        $this->engine->delete_post_translations( $this->post_id );

        $this->assertFalse( $this->engine->translation_exists( $this->post_id, 'sw', 'post_title' ) );
    }

    public function test_get_all_translations_groups_by_lang(): void {
        $this->engine->save_translation( $this->post_id, 'sw', 'post_title', 'Habari Dunia' );
        $this->engine->save_translation( $this->post_id, 'fr', 'post_title', 'Bonjour' );

        $all = $this->engine->get_all_translations( $this->post_id );

        $this->assertArrayHasKey( 'sw', $all );
        $this->assertArrayHasKey( 'fr', $all );
        $this->assertSame( 'Habari Dunia', $all['sw']['post_title'] );
    }

    public function test_upsert_overwrites_existing_translation(): void {
        $this->engine->save_translation( $this->post_id, 'sw', 'post_title', 'Old title' );
        $this->engine->save_translation( $this->post_id, 'sw', 'post_title', 'New title' );

        $result = $this->engine->get_translation( $this->post_id, 'sw', 'post_title' );
        $this->assertSame( 'New title', $result );
    }

    public function test_translate_post_bails_on_missing_api_key(): void {
        delete_option( 'aimt_openai_api_key' );
        update_option( 'aimt_enabled_languages', [ 'en', 'sw' ] );
        update_option( 'aimt_base_language', 'en' );

        $results = $this->engine->translate_post( $this->post_id );

        $this->assertNotEmpty( $results );
        $this->assertSame( 'no_api_key', $results[0]['status'] );
    }
}
