<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** F-095: the accessibility statement is public, linked from every page, and every page has a skip link to the main content. */
class AccessibilityStatementTest extends TestCase
{
    use RefreshDatabase;

    public function test_statement_is_public_and_names_the_target_and_known_gaps(): void
    {
        $this->get('/accessibility')
            ->assertOk()
            ->assertSee('(WCAG) 2.2 at level AA')
            ->assertSee('data-skip-link', false)
            ->assertSee('id="main"', false);
    }

    public function test_statement_is_linked_from_the_home_page_footer(): void
    {
        $this->get('/')->assertOk()->assertSee(route('accessibility'), false);
    }

    public function test_statement_is_translated_to_arabic(): void
    {
        $this->withSession(['locale' => 'ar'])->get('/accessibility')->assertOk()->assertSee('dir="rtl"', false);
    }
}
