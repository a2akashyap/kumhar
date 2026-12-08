<?php

namespace Database\Seeders;

use App\Models\Page;
use Illuminate\Database\Seeder;

/** The website's pages with the titles and banner text of the original HTML site. Existing edits are kept. */
class PagesSeeder extends Seeder
{
    public function run(): void
    {
        $pages = [
            ['home', 'Home', 'Bardiya Samaj Indore — Community, Festivals & Seva', 'Official community website of Bardiya Samaj Indore at Prajapati Dharamshala, Marimata Square. Events, festivals, member and business directory, membership.', null, null, null],
            ['about', 'About Us', 'About Us — Bardiya Samaj Indore', 'History, mission, vision, objectives and committee members of Bardiya Samaj Indore.', 'About Us', 'हमारे बारे में', 'Who we are, what we stand for, and the people who serve the community.'],
            ['members', 'Member Directory', 'Member Directory — Bardiya Samaj Indore', 'Search the families of Bardiya Samaj Indore by name, area and profession.', 'Member Directory', 'सदस्य सूची', 'Families of the samaj across Indore. Sample data shown for demonstration.'],
            ['events', 'Events & Festivals', 'Events & Festivals — Bardiya Samaj Indore', 'Upcoming and past events, festival celebrations, calendar and photo gallery of Bardiya Samaj Indore.', 'Events & Festivals', 'कार्यक्रम एवं त्योहार', 'Celebrations, sammelans and seva at the Prajapati Dharamshala.'],
            ['business', 'Business Directory', 'Business Directory — Bardiya Samaj Indore', 'Shops, clinics and services run by members of Bardiya Samaj Indore.', 'Business Directory', 'व्यापार निर्देशिका', 'Shops, clinics and services run by samaj members. Buy local, support each other.'],
            ['membership', 'Membership', 'Membership — Bardiya Samaj Indore', 'Register your family with Bardiya Samaj Indore, log in and manage your member profile.', 'Membership', 'सदस्यता', 'Register your family with the samaj, or manage your profile.'],
            ['contact', 'Contact Us', 'Contact Us — Bardiya Samaj Indore', 'Contact Bardiya Samaj Indore at Prajapati Dharamshala, Near Marimata Square, Indore.', 'Contact Us', 'संपर्क करें', 'Questions about membership, events or Dharamshala bookings? Write to the committee.'],
        ];

        foreach ($pages as [$slug, $name, $title, $description, $heading, $headingHi, $intro]) {
            Page::firstOrCreate(['slug' => $slug], [
                'name' => $name, 'meta_title' => $title, 'meta_description' => $description,
                'heading' => $heading, 'heading_hi' => $headingHi, 'intro' => $intro,
            ]);
        }
    }
}
