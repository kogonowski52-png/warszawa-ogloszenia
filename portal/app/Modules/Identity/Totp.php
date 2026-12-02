<?php

namespace App\Modules\Identity;

use App\Modules\Users\User;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Facades\DB;
use PragmaRX\Google2FA\Google2FA;

final class Totp
{
    public function __construct(private Google2FA $generator) {}

    public function secret(): string
    {
        return $this->generator->generateSecretKey();
    }

    public function qr(string $email, string $secret): string
    {
        $uri = $this->generator->getQRCodeUrl((string) config('app.name'), $email, $secret);
        $writer = new Writer(new ImageRenderer(new RendererStyle(210), new SvgImageBackEnd));

        return 'data:image/svg+xml;base64,'.base64_encode($writer->writeString($uri));
    }

    public function step(string $secret, string $code, int $last = 0): ?int
    {
        if (! preg_match('/\A[0-9]{6}\z/D', $code)) {
            return null;
        }
        $matched = $this->generator->verifyKeyNewer($secret, $code, $last, 1, intdiv(now()->timestamp, 30));

        return is_int($matched) ? $matched : null;
    }

    public function verify(User $user, string $code): bool
    {
        if (! $user->two_factor_secret) {
            return false;
        }
        $step = $this->step($user->two_factor_secret, $code, $user->two_factor_last_step);
        if ($step !== null) {
            $user->forceFill(['two_factor_last_step' => $step])->save();

            return true;
        }

        $code = strtoupper(str_replace('-', '', $code));

        return preg_match('/\A[0-9A-F]{20}\z/D', $code)
            && DB::table('recovery_codes')->where('user_id', $user->id)->where('digest', hash('sha256', $code))->delete() === 1;
    }

    /** @return list<string> */
    public function rotateRecoveryCodes(User $user): array
    {
        DB::table('recovery_codes')->where('user_id', $user->id)->delete();
        $codes = [];
        for ($count = 0; $count < 8; $count++) {
            $code = strtoupper(bin2hex(random_bytes(10)));
            DB::table('recovery_codes')->insert(['user_id' => $user->id, 'digest' => hash('sha256', $code)]);
            $codes[] = implode('-', str_split($code, 5));
        }

        return $codes;
    }
}
