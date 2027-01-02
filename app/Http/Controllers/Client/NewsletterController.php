<?php

namespace App\Http\Controllers\Client;

use App\Services\ChangeNotification;

use App\Http\Controllers\Controller;
use App\Models\Newsletter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

/**
 * Εγγραφή newsletter: ΕΝΑΣ πίνακας (newsletters), αυτός που βλέπει το admin.
 * Πριν η φόρμα footer έγραφε στον subscribers και οι εγγραφές δεν φαίνονταν ποτέ.
 */
class NewsletterController extends Controller
{
    public function store(Request $request)
    {
        $request->merge([
            'name' => trim((string) $request->input('name')),
            'email' => strtolower(trim((string) $request->input('email'))),
        ]);
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:newsletters,email',
        ]);

        $newsletter = Newsletter::create($data);

        $notification = ChangeNotification::created('newsletter', $newsletter, ['email']);
        return back()->with($notification);
    }

    /** Σελίδα επιβεβαίωσης διαγραφής (signed link, π.χ. από email). */
    public function unsubscribeConfirm(Newsletter $newsletter)
    {
        return view('newsletters.unsubscribe', [
            'newsletter' => $newsletter,
            // Φρέσκο signed URL για το POST της φόρμας επιβεβαίωσης.
            'confirmUrl' => URL::signedRoute('newsletters.unsubscribe.confirm', ['newsletter' => $newsletter->id]),
        ]);
    }

    public function unsubscribe(Newsletter $newsletter)
    {
        $beforeNotification = ChangeNotification::snapshot($newsletter);
        $newsletter->delete();
        $notification = ChangeNotification::deleted('newsletter', $newsletter, $beforeNotification);
        return redirect()->route('front.homepage')->with($notification);
    }
}
