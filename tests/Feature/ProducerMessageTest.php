<?php

namespace Tests\Feature;

use App\Models\ProducerMessage;
use App\Notifications\ProducerAnswered;
use App\Notifications\ProducerWrote;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\MakesCompanies;
use Tests\TestCase;

class ProducerMessageTest extends TestCase
{
    use MakesCompanies, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        Storage::fake('local');
    }

    public function test_producer_writes_and_the_admin_answers(): void
    {
        $admin = $this->makeAdmin();
        $producer = $this->makeProducer();
        $this->actingAs($producer)->get(route('producer.messages.index'))->assertOk()->assertDontSee('/producer/parts');
        $this->get('/producer/parts')->assertNotFound();
        $this->post(route('producer.messages.store'), ['type' => 'product', 'subject' => 'XP-900 <b>', 'body' => 'New model',
            'file' => UploadedFile::fake()->create('sheet.pdf', 50, 'application/pdf')])->assertSessionHasNoErrors()->assertRedirect();

        $message = ProducerMessage::sole();
        Storage::disk('local')->assertExists($message->file);
        Notification::assertSentTo($admin, ProducerWrote::class, fn ($n) => str_contains($n->toTelegram($admin), 'XP-900') && $n->toMail($admin));

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertSee('Xprinter vakilining yangi xabari');
        $this->get(route('admin.producer-messages.index'))->assertOk()->assertSee('XP-900 &lt;b&gt;', false);
        $this->get(route('admin.producer-messages.show', $message))->assertOk()->assertSee('New model')->assertSee('sheet.pdf');
        $this->assertNotNull($message->fresh()->read_at);
        $this->get(route('admin.producer-messages.file', $message))->assertOk()->assertDownload('sheet.pdf');
        $this->patch(route('admin.producer-messages.reply', $message), ['reply' => ''])->assertSessionHasErrors('reply');
        $this->patch(route('admin.producer-messages.reply', $message), ['reply' => 'Thank you'])->assertRedirect();

        Notification::assertSentTo($producer, ProducerAnswered::class, fn ($n) => str_contains($n->toTelegram($producer), 'Thank you'));
        $this->actingAs($producer)->get(route('producer.messages.index'))->assertSee('Thank you');
        $this->get(route('producer.messages.file', $message))->assertOk();
    }

    public function test_others_see_nothing(): void
    {
        $message = ProducerMessage::create(['user_id' => $this->makeProducer()->id, 'type' => 'news', 'subject' => 'Secret', 'body' => 'x', 'file' => 'producer-messages/a.pdf', 'file_name' => 'a.pdf']);
        Storage::disk('local')->put('producer-messages/a.pdf', 'x');

        $this->actingAs($this->makeProducer())->get(route('producer.messages.index'))->assertOk()->assertDontSee('Secret');
        $this->get(route('producer.messages.file', $message))->assertNotFound();
        $this->get(route('admin.producer-messages.show', $message))->assertForbidden();
        $this->actingAs($this->makeOwnerWithCompany())->get(route('producer.messages.index'))->assertForbidden();
        $this->actingAs($this->makeProducer())->post(route('producer.messages.store'), ['type' => 'zzz', 'subject' => '', 'body' => '',
            'file' => UploadedFile::fake()->create('virus.exe', 5)])->assertSessionHasErrors(['type', 'subject', 'body', 'file']);
    }
}
