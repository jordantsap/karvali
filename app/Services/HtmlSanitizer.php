<?php
namespace App\Services;
// Καθαρισμός HTML περιγραφών owner πριν την εμφάνιση (stored XSS).
// Επιτρέπεται απλή μορφοποίηση, αφαιρούνται script/iframe/event handlers/javascript: links.
class HtmlSanitizer {
    public static function clean(?string $html): string {
        if (!$html) return '';
        $config = \HTMLPurifier_Config::createDefault();
        $config->set('Core.Encoding', 'UTF-8');
        $config->set('Cache.DefinitionImpl', null);
        $config->set('HTML.Allowed', 'p,br,b,strong,i,em,u,ul,ol,li,a[href|title],span,div,h2,h3,h4,blockquote');
        $config->set('URI.AllowedSchemes', ['http' => true, 'https' => true, 'mailto' => true]);
        $config->set('AutoFormat.RemoveEmpty', true);
        return (new \HTMLPurifier($config))->purify($html);
    }
}
