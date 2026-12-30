<?php

namespace Tests\Feature;

use App\Models\MailCredential;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

class SendMailTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // The mail_credentials table was created by hand, so no migration builds it for the test database.
        if (! Schema::hasTable('mail_credentials')) {
            Schema::create('mail_credentials', function (Blueprint $table) {
                $table->id();
                $table->string('mail_mailer')->default('smtp');
                $table->string('mail_host')->nullable();
                $table->string('mail_port')->nullable();
                $table->string('mail_username')->nullable();
                $table->string('mail_password')->nullable();
                $table->string('mail_encryption')->nullable();
                $table->string('mail_from_address')->nullable();
                $table->string('mail_from_name')->nullable();
                $table->tinyInteger('status')->default(1);
                $table->timestamps();
            });
        }
    }

    public function test_it_sends_with_the_saved_sender_and_escapes_the_body(): void
    {
        Event::fake([MessageSent::class]);
        $this->createCredential();

        $result = send_mail('customer@example.com', 'Booking Confirmed', ['body' => 'Hello <b>Ravi</b>']);

        $this->assertSame(['status' => 1, 'error' => null], $result);
        Event::assertDispatched(MessageSent::class, function (MessageSent $event): bool {
            return $event->message->getTo()[0]->getAddress() === 'customer@example.com'
                && $event->message->getFrom()[0]->getAddress() === 'sender@example.com'
                && $event->message->getSubject() === 'Booking Confirmed'
                && str_contains($event->message->getHtmlBody(), 'Hello &lt;b&gt;Ravi&lt;/b&gt;');
        });
    }

    public function test_it_returns_zero_without_an_error_when_mail_is_turned_off(): void
    {
        Event::fake([MessageSent::class]);
        $this->createCredential(['status' => 0]);

        $result = send_mail('customer@example.com', 'Booking Confirmed');

        $this->assertSame(['status' => 0, 'error' => null], $result);
        Event::assertNotDispatched(MessageSent::class);
    }

    public function test_it_returns_and_logs_the_error_when_the_mail_server_is_unreachable(): void
    {
        Exceptions::fake();
        $this->createCredential([
            'mail_mailer' => 'smtp',
            'mail_host' => '127.0.0.1',
            'mail_port' => '1',
            'mail_encryption' => 'ssl',
        ]);

        $result = send_mail('customer@example.com', 'Booking Confirmed');

        $this->assertSame(0, $result['status']);
        $this->assertStringContainsString('ssl://127.0.0.1:1', $result['error']);
        Exceptions::assertReported(TransportException::class);
    }

    public function test_it_returns_an_error_when_the_customer_has_no_email(): void
    {
        $this->createCredential();

        $this->assertSame(
            ['status' => 0, 'error' => 'Recipient email address is missing.'],
            send_mail(null, 'Booking Confirmed'),
        );
    }

    public function test_it_returns_an_error_when_mail_settings_are_missing(): void
    {
        $this->assertSame(
            ['status' => 0, 'error' => 'Mail settings are missing.'],
            send_mail('customer@example.com', 'Booking Confirmed'),
        );
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createCredential(array $attributes = []): void
    {
        MailCredential::create([
            'mail_mailer' => 'array',
            'mail_from_address' => 'sender@example.com',
            'mail_from_name' => 'Jupiter AstroFin',
            'status' => 1,
            ...$attributes,
        ]);
    }
}
