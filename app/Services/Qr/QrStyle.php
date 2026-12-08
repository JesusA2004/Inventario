<?php

namespace App\Services\Qr;

/**
 * Normaliza la configuración de estilo de un QR que llega de una plantilla
 * de etiqueta (JSON editable por el usuario) a valores seguros.
 */
final class QrStyle
{
    /**
     * @return array{module:string, eye_frame:string, eye_ball:string, foreground:string, background:string, eye_color:?string, eye_ball_color:?string, quiet_zone:int, logo:?string, logo_size:float}
     */
    public static function defaults(): array
    {
        return [
            'module' => 'square',
            'eye_frame' => 'square',
            'eye_ball' => 'square',
            'foreground' => '#0f172a',
            'background' => '#ffffff',
            'eye_color' => null,
            'eye_ball_color' => null,
            'quiet_zone' => 2,
            'logo' => null,
            'logo_size' => 0.22,
        ];
    }

    /**
     * @param  array<string, mixed>  $style
     * @return array{module:string, eye_frame:string, eye_ball:string, foreground:string, background:string, eye_color:?string, eye_ball_color:?string, quiet_zone:int, logo:?string, logo_size:float}
     */
    public static function normalize(array $style): array
    {
        $d = self::defaults();
        $pick = static fn (string $key, array $allowed): string => in_array($style[$key] ?? null, $allowed, true) ? (string) $style[$key] : $allowed[0];
        $hex = static fn (mixed $v): ?string => is_string($v) && preg_match('/^#[0-9a-fA-F]{3,8}$/', $v) === 1 ? $v : null;

        $logo = $style['logo'] ?? null;
        $logo = is_string($logo) && (str_starts_with($logo, 'data:image/') || str_starts_with($logo, '/') || str_starts_with($logo, 'http')) ? $logo : null;

        $background = $style['background'] ?? $d['background'];

        return [
            'module' => $pick('module', StyledQrRenderer::MODULE_STYLES),
            'eye_frame' => $pick('eye_frame', StyledQrRenderer::EYE_FRAME_STYLES),
            'eye_ball' => $pick('eye_ball', StyledQrRenderer::EYE_BALL_STYLES),
            'foreground' => $hex($style['foreground'] ?? null) ?? $d['foreground'],
            'background' => $background === 'transparent' ? 'transparent' : ($hex($background) ?? $d['background']),
            'eye_color' => $hex($style['eye_color'] ?? null),
            'eye_ball_color' => $hex($style['eye_ball_color'] ?? null),
            'quiet_zone' => max(0, min(6, (int) ($style['quiet_zone'] ?? $d['quiet_zone']))),
            'logo' => $logo,
            'logo_size' => max(0.12, min(0.26, (float) ($style['logo_size'] ?? $d['logo_size']))),
        ];
    }
}
