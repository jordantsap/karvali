<?php
namespace App\Http\Middleware;
use App\Services\SafeUpload;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
// Κάθε upload στο site είναι εικόνα: έλεγχος mime (από περιεχόμενο) + μέγεθος, κεντρικά για όλα τα forms.
class ValidateImageUploads {
    public function handle(Request $request, Closure $next) {
        foreach ($this->flatten($request->allFiles()) as $field => $file) {
            if (!$file instanceof UploadedFile) continue;
            if (!$file->isValid() || !isset(SafeUpload::MIME_EXT[SafeUpload::mime($file)])
                || $file->getSize() > SafeUpload::MAX_KB * 1024) {
                throw ValidationException::withMessages([
                    $field => __('front.upload_image_only'),
                ]);
            }
        }
        return $next($request);
    }
    private function flatten(array $files, string $prefix = ''): array {
        $out = [];
        foreach ($files as $key => $value) {
            $name = $prefix === '' ? (string) $key : $prefix . '.' . $key;
            if (is_array($value)) $out += $this->flatten($value, $name);
            else $out[$name] = $value;
        }
        return $out;
    }
}
