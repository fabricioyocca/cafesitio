<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreNewsletterSubscriptionRequest;
use App\Models\Subscriber;
use Illuminate\Http\RedirectResponse;

class NewsletterSubscriptionController extends Controller
{
    /**
     * Store a newsletter subscription. Subscribing twice is not an error.
     */
    public function store(StoreNewsletterSubscriptionRequest $request): RedirectResponse
    {
        Subscriber::firstOrCreate(['email' => $request->validated('email')]);

        return redirect()
            ->to(route('home').'#newsletter')
            ->with('newsletter_status', '¡Gracias! Ya estás en la lista.');
    }
}
