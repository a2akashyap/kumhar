<?php

namespace App\Services;

use App\Models\Announcement;
use App\Models\Business;
use App\Models\CommitteeMember;
use App\Models\Event;
use App\Models\NewsItem;
use App\Models\Setting;
use Illuminate\Support\Str;

/**
 * Free, offline chatbot: matches keywords (English, Hindi, Hinglish) to an intent
 * and answers from the site's public content. Used when no Claude API key is set.
 */
class LocalChatbot
{
    private const INTENTS = [
        'greeting' => ['hi', 'hello', 'hey', 'namaste', 'namaskar', 'नमस्ते', 'नमस्कार', 'हेलो', 'जय'],
        'thanks' => ['thanks', 'thank', 'thankyou', 'dhanyavad', 'shukriya', 'धन्यवाद', 'शुक्रिया'],
        'events' => ['event', 'events', 'festival', 'festivals', 'program', 'programme', 'upcoming', 'karyakram', 'tyohar', 'utsav', 'कार्यक्रम', 'त्योहार', 'उत्सव', 'आयोजन'],
        'membership' => ['member', 'membership', 'join', 'register', 'registration', 'signup', 'sadasya', 'sadasyata', 'सदस्य', 'सदस्यता', 'जुड़ना', 'पंजीकरण'],
        'contact' => ['contact', 'phone', 'call', 'mobile', 'number', 'email', 'mail', 'address', 'location', 'where', 'timing', 'timings', 'hours', 'open', 'office', 'pata', 'samay', 'sampark', 'संपर्क', 'फोन', 'पता', 'समय', 'कार्यालय', 'नंबर'],
        'committee' => ['committee', 'president', 'secretary', 'treasurer', 'office-bearer', 'adhyaksh', 'sachiv', 'samiti', 'समिति', 'अध्यक्ष', 'सचिव', 'कोषाध्यक्ष', 'पदाधिकारी'],
        'business' => ['business', 'businesses', 'shop', 'shops', 'store', 'directory', 'vyapar', 'dukan', 'dukaan', 'व्यापार', 'व्यवसाय', 'दुकान', 'डायरेक्टरी'],
        'news' => ['news', 'announcement', 'announcements', 'notice', 'update', 'updates', 'samachar', 'suchna', 'समाचार', 'सूचना', 'घोषणा'],
    ];

    private const STOP_WORDS = [
        'the', 'a', 'an', 'is', 'are', 'of', 'in', 'on', 'for', 'to', 'and', 'or', 'any', 'me', 'my', 'i', 'you', 'we', 'do', 'does',
        'what', 'which', 'who', 'how', 'can', 'there', 'near', 'about', 'tell', 'show', 'list', 'find', 'please', 'kya', 'hai', 'ka', 'ki', 'ke', 'me',
    ];

    public function reply(string $question): string
    {
        $text = Str::lower(trim($question));
        $words = preg_split('/[^\p{L}\p{M}\p{N}-]+/u', $text, -1, PREG_SPLIT_NO_EMPTY);

        // Questions about a specific business win over the generic "business" intent.
        if ($match = $this->businessMatch($words)) {
            return $match;
        }

        $scores = [];
        foreach (self::INTENTS as $intent => $keywords) {
            $scores[$intent] = count(array_intersect($words, $keywords));
        }
        arsort($scores);
        $intent = key($scores);

        if (current($scores) === 0) {
            return $this->fallback();
        }

        return match ($intent) {
            'greeting' => "Namaste! 🙏 Welcome to " . Setting::read('site_name') . ". Ask me about events, membership, committee, the business directory or how to contact us.",
            'thanks' => 'You are most welcome! 🙏 Let me know if you need anything else.',
            'events' => $this->events(),
            'membership' => $this->membership(),
            'contact' => $this->contact($words),
            'committee' => $this->committee(),
            'business' => $this->businessList(),
            'news' => $this->news(),
        };
    }

    private function events(): string
    {
        $events = Event::where('event_date', '>=', today())->orderBy('event_date')->limit(5)->get();
        if ($events->isEmpty()) {
            return 'There are no upcoming events listed right now. Please check the Events page again soon.';
        }
        $lines = $events->map(fn ($e) => "• {$e->title} — {$e->event_date->format('j M Y')}"
            . ($e->event_time ? ", {$e->event_time}" : '') . ($e->venue ? " at {$e->venue}" : ''));

        return "Upcoming events:\n" . $lines->implode("\n") . "\n\nSee the Events & Festivals page (/events) for details and registration.";
    }

    private function membership(): string
    {
        if (! Setting::read('registrations_open')) {
            return 'New member registrations are closed at the moment. Please contact the office for details: ' . Setting::read('phone') . '.';
        }

        return "You can join the Samaj online from the Membership page (/membership): choose a plan, fill in your family details and submit. After registering you can log in and register for events.\nNeed help? Call " . Setting::read('phone') . '.';
    }

    private function contact(array $words): string
    {
        $s = Setting::values();
        $asked = fn (array $keys) => (bool) array_intersect($words, $keys);

        if ($asked(['email', 'mail'])) {
            return "Email us at {$s['email']}.";
        }
        if ($asked(['timing', 'timings', 'hours', 'open', 'samay', 'समय'])) {
            return $s['office_hours'] ?: 'Please call the office for timings: ' . $s['phone'];
        }
        if ($asked(['address', 'location', 'where', 'pata', 'पता'])) {
            return "Our address: {$s['address']}.";
        }

        return "📍 {$s['address']}\n📞 {$s['phone']}\n✉️ {$s['email']}\n🕒 {$s['office_hours']}";
    }

    private function committee(): string
    {
        $members = CommitteeMember::where('is_active', true)->orderBy('sort_order')->orderBy('id')->get();
        if ($members->isEmpty()) {
            return 'The committee list is not published yet. Please contact the office.';
        }
        $lines = $members->map(fn ($c) => "• {$c->name} — {$c->role}" . ($c->show_contact && $c->mobile ? " ({$c->mobile})" : ''));

        return "Our committee:\n" . $lines->implode("\n");
    }

    private function businessList(): string
    {
        $categories = Business::distinct()->orderBy('category')->pluck('category');
        if ($categories->isEmpty()) {
            return 'No businesses are listed yet. Members can be listed from the Business page.';
        }

        return 'Our business directory has: ' . $categories->implode(', ') . ".\nTell me a category or shop name (for example \"" . $categories->first() . "\"), or browse /business.";
    }

    /** Looks for a business whose name, category, owner or description contains one of the words. */
    private function businessMatch(array $words): ?string
    {
        $terms = array_values(array_filter($words, fn ($w) => mb_strlen($w) >= 4
            && ! in_array($w, self::STOP_WORDS, true)
            && ! in_array($w, array_merge(...array_values(self::INTENTS)), true)));
        if (! $terms) {
            return null;
        }

        $found = Business::query()->where(function ($q) use ($terms) {
            foreach ($terms as $term) {
                $like = '%' . addcslashes($term, '%_\\') . '%';
                $q->orWhere('name', 'like', $like)->orWhere('category', 'like', $like)
                    ->orWhere('owner', 'like', $like)->orWhere('description', 'like', $like);
            }
        })->limit(4)->get();

        if ($found->isEmpty()) {
            return null;
        }

        $lines = $found->map(fn ($b) => "• {$b->name} ({$b->category}) — {$b->address}"
            . ($b->phone ? ", 📞 {$b->phone}" : '') . ($b->hours ? ", {$b->hours}" : ''));

        return "Here is what I found in our business directory:\n" . $lines->implode("\n");
    }

    private function news(): string
    {
        $announcements = Announcement::orderByDesc('published_on')->limit(4)->get()
            ->map(fn ($a) => "• {$a->published_on->format('j M')}: {$a->title}");
        $news = NewsItem::orderByDesc('published_on')->limit(3)->get()
            ->map(fn ($n) => "• {$n->published_on->format('j M')}: {$n->title}");

        if ($announcements->isEmpty() && $news->isEmpty()) {
            return 'There are no announcements right now.';
        }

        return trim("Latest announcements:\n" . $announcements->implode("\n") . ($news->isEmpty() ? '' : "\n\nNews:\n" . $news->implode("\n")));
    }

    private function fallback(): string
    {
        return "Sorry, I didn't understand that. You can ask me about events, membership, committee, businesses, announcements or contact details — or call the office on " . Setting::read('phone') . '.';
    }
}
