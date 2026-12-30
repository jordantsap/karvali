<?php
namespace App\Services;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
// Όνομα αρχείου από τον server: τυχαίο + επέκταση από το πραγματικό mime, ποτέ από τον client.
class SafeUpload {
    public const MIME_EXT = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];
    public const MAX_KB = 5120;
    // Πραγματικό mime από περιεχόμενο. getMimeType() μπορεί να αποτύχει
    // (π.χ. fake image σε Windows), οπότε δοκιμάζουμε και άλλους δρόμους.
    public static function mime(UploadedFile $file): ?string {
        $candidates = [];
        try { $candidates[] = $file->getMimeType(); } catch (\Throwable $e) {}
        $path = $file->getRealPath() ?: $file->getPathname();
        if ($path && is_file($path)) {
            if (function_exists('mime_content_type')) $candidates[] = @mime_content_type($path);
            $info = @getimagesize($path);
            if ($info && !empty($info['mime'])) $candidates[] = $info['mime'];
        }
        try {
            $guess = $file->guessExtension();
            $byExt = array_search($guess === 'jpeg' ? 'jpg' : $guess, self::MIME_EXT, true);
            if ($byExt) $candidates[] = $byExt;
        } catch (\Throwable $e) {}
        foreach ($candidates as $mime) {
            if ($mime && isset(self::MIME_EXT[$mime])) return $mime;
        }
        return $candidates[0] ?? null;
    }
    public static function filename(UploadedFile $file): string {
        $ext = self::MIME_EXT[self::mime($file)] ?? 'bin';
        return Str::random(32) . '.' . $ext;
    }
}
