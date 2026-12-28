<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use PHPMailer\PHPMailer\PHPMailer;

const RESET_EMAIL = 'victim@acme-corp.example';
const RESET_LOOKALIKE = 'victim@ácme-corp.example';

beforeEach(function () {
    config(['mail.from.address' => 'mercator@example.test']);

    // Collects the recipients and the bodies instead of talking to an SMTP server
    $this->recipients = $recipients = new ArrayObject;
    $this->bodies = $bodies = new ArrayObject;
    $this->app->bind(PHPMailer::class, fn () => new class($recipients, $bodies) extends PHPMailer
    {
        public function __construct(private ArrayObject $sentTo, private ArrayObject $sentBodies)
        {
            parent::__construct(true);
        }

        public function send(): bool
        {
            foreach ($this->getToAddresses() as [$address]) {
                $this->sentTo->append($address);
            }

            $this->sentBodies->append($this->Body);

            return true;
        }
    });

    $this->user = User::factory()->create([
        'email' => RESET_EMAIL,
        'password' => Hash::make('Old-Passw0rd'),
    ]);
});

function storeResetToken(string $email, int $ageInMinutes = 0): string
{
    $token = Str::random(64);
    DB::table('password_resets')->insert([
        'email' => $email,
        'token' => $token,
        'created_at' => now()->subMinutes($ageInMinutes),
    ]);

    return $token;
}

function resetPayload(string $email, string $token): array
{
    return [
        'email' => $email,
        'token' => $token,
        'password' => 'New-Passw0rd-1',
        'password_confirmation' => 'New-Passw0rd-1',
    ];
}

test('the reset link is sent to the stored address and works', function () {
    $this->post(route('forget.password.post'), ['email' => RESET_EMAIL])->assertSessionHasNoErrors();

    expect($this->recipients->getArrayCopy())->toBe([RESET_EMAIL]);

    $token = DB::table('password_resets')->where('email', RESET_EMAIL)->value('token');
    $this->post(route('reset.password.post'), resetPayload(RESET_EMAIL, $token))->assertRedirect('/login');

    expect(Hash::check('New-Passw0rd-1', $this->user->refresh()->password))->toBeTrue()
        ->and(DB::table('password_resets')->count())->toBe(0);
});

test('a look-alike address never receives the reset link', function (string $address) {
    $this->post(route('forget.password.post'), ['email' => $address]);

    // Accent-insensitive collation: mail to the real user. Otherwise: no mail at all.
    expect(array_diff($this->recipients->getArrayCopy(), [RESET_EMAIL]))->toBe([])
        ->and(DB::table('password_resets')->pluck('email')->diff([RESET_EMAIL])->all())->toBe([]);

    if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
        expect($this->recipients->getArrayCopy())->toBe([RESET_EMAIL]);
    }
})->with([
    'accent in the domain' => RESET_LOOKALIKE,
    'accent in the local part' => 'víctim@acme-corp.example',
]);

test('the reset link uses APP_URL and not the host of the request', function (string $appUrl) {
    config(['app.url' => $appUrl]);

    $this->post('http://evil.example/forget-password', ['email' => RESET_EMAIL]);

    $token = DB::table('password_resets')->where('email', RESET_EMAIL)->value('token');
    expect($this->bodies)->toHaveCount(1)
        ->and($this->bodies[0])->toContain("href='".rtrim($appUrl, '/')."/reset-password/{$token}'")
        ->and($this->bodies[0])->not->toContain('evil.example');
})->with([
    'https://mercator.example.test',
    'https://intranet.example.test/mercator/',
]);

test('an unknown address gets the same answer and no mail', function () {
    $this->post(route('forget.password.post'), ['email' => 'nobody@acme-corp.example'])
        ->assertSessionHas('message');

    expect($this->recipients)->toHaveCount(0);
});

test('a second mail is only sent after 15 minutes', function () {
    storeResetToken(RESET_EMAIL, 14);
    $this->post(route('forget.password.post'), ['email' => RESET_EMAIL]);
    expect($this->recipients)->toHaveCount(0);

    $this->travel(2)->minutes();
    $this->post(route('forget.password.post'), ['email' => RESET_EMAIL]);
    expect($this->recipients)->toHaveCount(1)
        ->and(DB::table('password_resets')->count())->toBe(1);
});

test('an expired or invalid token is refused', function (int $age, bool $valid) {
    $token = storeResetToken(RESET_EMAIL, $age);

    $this->post(route('reset.password.post'), resetPayload(RESET_EMAIL, $valid ? $token : 'wrong'))
        ->assertSessionHasErrors('email');

    expect(Hash::check('Old-Passw0rd', $this->user->refresh()->password))->toBeTrue();
})->with([
    'expired' => [61, true],
    'invalid' => [0, false],
]);

test('password reset requests are rate limited', function (string $route) {
    foreach (range(1, 10) as $i) {
        $this->post(route($route), [])->assertRedirect();
    }

    $this->post(route($route), [])->assertTooManyRequests();
})->with(['forget.password.post', 'reset.password.post']);
