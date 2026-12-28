<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\MailerService;
use Carbon\Carbon;
use DB;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\View\View;
use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\PHPMailer;

class ForgotPasswordController extends Controller
{
    /** Minimum delay between two reset mails for the same account. */
    private const MAIL_INTERVAL_MINUTES = 15;

    /**
     * Show the reset password form
     */
    public function showForgetPasswordForm(): View
    {
        return view('auth.passwords.email');
    }

    /**
     * Generated a reset token
     */
    public function submitForgetPasswordForm(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => 'required|string|email',
        ]);

        // check users exists
        $user = $this->findUserByEmail($request->email);
        if ($user === null) {
            // Log incident
            Log::warning('Unknown reset email used : '.$request->email);

            // return with same message
            return back()->with('message', 'We have e-mailed your password reset link!');
        }

        // From here on, only use the address stored for the user, never the submitted one:
        // the database collation ignores accents, so they may be two different mailboxes.
        $email = $user->email;

        // Limit number of mail sent per minute (nospam)
        $previousTokenCreationDate = DB::table('password_resets')
            ->where('email', $email)
            ->max('created_at');

        if ($this->isYoungerThan($previousTokenCreationDate, self::MAIL_INTERVAL_MINUTES)) {
            // Log incident
            Log::warning('Request reset email already sent to : '.$email);

            // return with same message
            return back()->with('message', 'We have e-mailed your password reset link!');
        }

        // Generate random token
        $token = Str::random(64);

        // Delete previous reset token
        DB::table('password_resets')
            ->where('email', $email)
            ->delete();

        // Send Mail
        $mail = app(PHPMailer::class, ['exceptions' => true]);

        try {
            // Server settings
            MailerService::configure($mail);

            // Recipients
            $mail->setFrom(config('mail.from.address'));
            $mail->addAddress($email);

            // The host comes from APP_URL, never from the request: a forged Host header
            // would send the token to another site.
            $link = rtrim((string) config('app.url'), '/').route('reset.password.get', $token, false);

            // Content
            $mail->isHTML(true);                            // Set email format to HTML
            $mail->Subject = 'Mercator - Reset password';
            $mail->Body =
                '<html><body>'.
                '<h1>Forget Password Email</h1>'.
                'You can reset your password from the link:'.
                "<a href='".e($link)."'>Reset Password</a>".
                '</body></html>';

            // DKIM (optionnel)
            $mail->DKIM_domain = config('mail.dkim.domain'); // env('MAIL_DKIM_DOMAIN');
            $mail->DKIM_private = config('mail.dkim.private'); //  env('MAIL_DKIM_PRIVATE');
            $mail->DKIM_selector = config('mail.dkim.selector'); // env('MAIL_DKIM_SELECTOR');
            $mail->DKIM_passphrase = config('mail.dkim.passphrase'); // env('MAIL_DKIM_PASSPHRASE');
            $mail->DKIM_identity = $mail->From;

            // Send email
            $mail->send();

            Log::info("Message has been sent to {$email}");
        } catch (Exception $e) {
            Log::error("Message could not be sent. Mailer Error: {$mail->ErrorInfo}");

            return back()->withErrors(['mail' => "Message could not be sent. Mailer Error: {$mail->ErrorInfo}"]);
        }

        // Save token in reset_password table
        DB::table('password_resets')->insert([
            'email' => $email,
            'token' => $token,
            'created_at' => Carbon::now(),
        ]);

        return back()->with('message', 'We have e-mailed your password reset link!');
    }

    /**
     * Show reset password form
     */
    public function showResetPasswordForm($token): View
    {
        // Show reset token form (token validity is checked on submit)
        return view('auth.passwords.reset', ['token' => $token]);
    }

    /**
     * Reset the password
     */
    public function submitResetPasswordForm(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => 'required|string|email|exists:users',
            'token' => 'required|string',
            'password' => 'required|string|min:6|confirmed',
            'password_confirmation' => 'required',
        ]);

        // Check token from table
        $reset = DB::table('password_resets')
            ->where([
                'email' => $request->email,
                'token' => $request->token,
            ])
            ->first();

        // The reset applies to the account the token was issued for
        $user = $reset !== null
            && hash_equals($reset->token, $request->token)
            && $this->isYoungerThan($reset->created_at, (int) config('auth.passwords.users.expire', 60))
                ? $this->findUserByEmail($reset->email)
                : null;

        if ($user === null) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => trans('passwords.token')]);
        }

        // Update password
        $user->update(['password' => Hash::make($request->password)]);

        // Remove token from table
        DB::table('password_resets')->where('email', $reset->email)->delete();

        // Redirect
        return redirect('/login')->with('message', 'Your password has been changed!');
    }

    /**
     * Find an active user by email, preferring the exact address when the
     * database collation considers several addresses as equal.
     */
    private function findUserByEmail(string $email): ?User
    {
        $users = User::where('email', $email)->orderBy('id')->get();

        return $users->firstWhere('email', $email) ?? $users->first();
    }

    private function isYoungerThan(?string $date, int $minutes): bool
    {
        return $date !== null && Carbon::parse($date)->isAfter(Carbon::now()->subMinutes($minutes));
    }
}
