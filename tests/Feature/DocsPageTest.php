<?php

namespace Tests\Feature;

use Tests\TestCase;

class DocsPageTest extends TestCase
{
    public function test_docs_page_is_public_and_contains_the_product_tutorial(): void
    {
        $this->get(route('docs'))
            ->assertOk()
            ->assertSeeText('Dari tiket masuk sampai masalah selesai.')
            ->assertSeeText('Buat tiket yang mudah ditindaklanjuti')
            ->assertSeeText('Triage, balas, dan selesaikan tiket')
            ->assertSee('images/docs/01-login.png')
            ->assertSee('images/docs/07-create-ticket.png')
            ->assertDontSee('admin@helpdesk.test')
            ->assertDontSee('customer0@demo.test');

        $this->assertGuest();
    }

    public function test_tutorial_screenshots_are_available_as_public_assets(): void
    {
        foreach ([
            '01-login',
            '03-support-inbox',
            '04-ticket-detail',
            '05-ai-provider-setup',
            '06-customer-dashboard',
            '07-create-ticket',
            '08-ai-provider-form',
        ] as $screenshot) {
            $this->assertFileExists(public_path("images/docs/{$screenshot}.png"));
        }
    }
}
