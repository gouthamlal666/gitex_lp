<?php

namespace Tests\Feature;

use App\Livewire\Admin\Leads;
use App\Livewire\Admin\Login;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class LeadsTest extends TestCase
{
    use RefreshDatabase;

    private array $lead = [
        'full_name' => 'Test Founder', 'whatsapp' => '+971501234567', 'email' => 'founder@example.com',
        'meet_how' => 'Online video call', 'setting_up' => 'New UAE company', 'start_when' => 'This month', 'utm_source' => 'linkedin',
    ];

    public function test_landing_form_saves_a_lead(): void
    {
        $this->postJson('/leads', $this->lead)->assertCreated();
        $this->assertDatabaseHas('leads', ['full_name' => 'Test Founder', 'status' => 'new', 'utm_source' => 'linkedin']);
    }

    public function test_invalid_lead_is_rejected_and_honeypot_is_ignored(): void
    {
        $this->postJson('/leads', ['full_name' => '', 'whatsapp' => 'abc'])->assertUnprocessable();
        $this->postJson('/leads', $this->lead + ['company_fax' => 'bot'])->assertCreated();
        $this->assertDatabaseCount('leads', 0);
    }

    public function test_admin_pages_need_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/leads/export')->assertRedirect('/admin/login');
    }

    public function test_admin_can_log_in_and_wrong_password_fails(): void
    {
        User::factory()->create(['email' => 'admin@ragroup.ae', 'password' => 'correct-password']);

        Livewire::test(Login::class)->set('email', 'admin@ragroup.ae')->set('password', 'nope')->call('login')->assertHasErrors('email');
        $this->assertGuest();

        Livewire::test(Login::class)->set('email', 'admin@ragroup.ae')->set('password', 'correct-password')->call('login')->assertRedirect('/admin');
        $this->assertAuthenticated();
    }

    public function test_dashboard_lists_filters_and_updates_leads(): void
    {
        $this->actingAs(User::factory()->create());
        $a = Lead::create($this->lead);
        Lead::create(['full_name' => 'Other Person', 'whatsapp' => '+447700900123'] + $this->lead);

        $this->get('/admin')->assertOk()->assertSee('Test Founder')->assertSee('Other Person');

        Livewire::test(Leads::class)->set('search', '4477')->assertSee('Other Person')->assertDontSee('Test Founder');

        Livewire::test(Leads::class)->call('open', $a->id)->set('editStatus', 'meeting_booked')->set('editNotes', 'Booked for 9 Dec')->call('save');
        $this->assertSame('meeting_booked', $a->fresh()->status);
        $this->assertNotNull($a->fresh()->contacted_at);

        $csv = $this->get('/admin/leads/export?status=meeting_booked')->assertOk()->streamedContent();
        $this->assertStringContainsString('Test Founder', $csv);
        $this->assertStringNotContainsString('Other Person', $csv);
    }
}
