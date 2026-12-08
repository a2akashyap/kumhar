<?php

namespace Database\Seeders;

use App\Models\Announcement;
use App\Models\Area;
use App\Models\Business;
use App\Models\CommitteeMember;
use App\Models\Event;
use App\Models\GalleryPhoto;
use App\Models\HeroSlide;
use App\Models\Member;
use App\Models\NewsItem;
use Illuminate\Database\Seeder;

/**
 * Loads the content that was hard-coded in the original HTML site's custom.js
 * (photo values are Unsplash photo ids, exactly as in the original).
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([RolesAndPermissionsSeeder::class, PagesSeeder::class]);

        $areas = collect(['Vijay Nagar', 'Palasia', 'Rajwada', 'Malharganj', 'Bhawarkua', 'Sudama Nagar', 'Khajrana', 'Annapurna'])
            ->mapWithKeys(fn ($name) => [$name => Area::firstOrCreate(['name' => $name])->id]);

        $members = [
            ['Ramesh Bardiya', 'Chartered Accountant', 'Finance', 'Vijay Nagar', 5, 2009, ['Sunita Bardiya (wife) — Teacher', 'Ankit Bardiya (son) — Software engineer', 'Neha Bardiya (daughter) — B.Com student', 'Kamla Devi (mother)']],
            ['Dr. Kavita Bardiya', 'Paediatrician', 'Medical', 'Palasia', 4, 2012, ['Dr. Sanjay Bardiya (husband) — Orthopaedic surgeon', 'Riya (daughter)', 'Aarav (son)']],
            ['Mahesh Bardiya', 'Pottery & handicrafts', 'Business', 'Malharganj', 6, 1998, ['Geeta Bardiya (wife)', 'Rohit Bardiya (son) — Partner, Shree Ganesh Pottery', 'Pooja Bardiya (daughter-in-law)', 'Two grandchildren']],
            ['Suresh Bardiya', 'Civil Engineer, PWD', 'Engineering', 'Sudama Nagar', 4, 2004, ['Meena Bardiya (wife)', 'Vikas (son)', 'Priya (daughter)']],
            ['Anita Bardiya', 'Advocate, District Court', 'Legal', 'Rajwada', 3, 2015, ['Rajendra Bardiya (husband) — Shop owner', 'Shubham (son)']],
            ['Prakash Bardiya', 'Retired Headmaster', 'Education', 'Bhawarkua', 2, 1991, ['Shanti Bardiya (wife)']],
            ['Deepak Bardiya', 'Electronics retailer', 'Business', 'Khajrana', 5, 2010, ['Rekha Bardiya (wife)', 'Three children']],
            ['Sneha Bardiya', 'UX Designer', 'Engineering', 'Annapurna', 4, 2021, ['Parents and younger brother']],
        ];
        foreach ($members as [$name, $profession, $group, $area, $size, $since, $family]) {
            Member::updateOrCreate(['name' => $name, 'user_id' => null], [
                'area_id' => $areas[$area], 'profession' => $profession, 'profession_group' => $group,
                'plan' => 'Family', 'family_size' => $size, 'member_since' => $since, 'family' => $family,
                'is_verified' => true, 'is_visible' => true,
            ]);
        }

        $committee = [
            ['Shri Prakash Bardiya', 'President'], ['Shri Suresh Bardiya', 'Vice President'],
            ['Shri Ramesh Bardiya', 'Secretary'], ['Smt. Anita Bardiya', 'Treasurer'],
            ['Smt. Geeta Bardiya', 'Mahila Mandal Head'], ['Shri Rohit Bardiya', 'Yuva Mandal Head'],
            ['Dr. Kavita Bardiya', 'Health Seva Convenor'], ['Shri Deepak Bardiya', 'Events Convenor'],
        ];
        foreach ($committee as $i => [$name, $role]) {
            CommitteeMember::updateOrCreate(['name' => $name, 'role' => $role], ['sort_order' => $i]);
        }

        $events = [
            ['1577083753695-e010191bacb5', 'Diwali Milan & Sneh Bhoj', '2026-11-01', '6:30 PM onwards', 'Prajapati Dharamshala', 'Festival', 'An evening of diyas, rangoli, cultural performances and a shared community dinner for all families.'],
            ['1659352791239-6a796c124088', 'Pratibha Samman Samaroh', '2026-11-22', '11:00 AM', 'Prajapati Dharamshala, Main Hall', 'Felicitation', 'Honouring students of the samaj who scored above 80% in Class 10 and 12 board examinations.'],
            ['1609253932702-796cbf3d3171', 'Raktdaan Shivir — Blood Donation Camp', '2026-12-14', '9:00 AM – 2:00 PM', 'Near Marimata Square', 'Seva', 'Organised with a city blood bank. Donors receive a certificate and refreshments.'],
            ['1659352787906-f809a3b9e86e', 'Yuvak-Yuvati Parichay Sammelan', '2027-01-18', '10:00 AM', 'Prajapati Dharamshala', 'Sammelan', 'Introduction meet for families of marriageable youth. Pre-registration required.'],
            ['1603228254119-e6a4d095dc59', 'Holi Milan Samaroh', '2026-03-15', '4:00 PM', 'Prajapati Dharamshala', 'Festival', 'Herbal colours, thandai and folk songs.'],
            ['1630001722538-a9a540da549b', 'Varshik Sadharan Sabha', '2026-06-08', '10:30 AM', 'Main Hall', 'Sammelan', 'Annual general meeting and committee report.'],
            ['1617184003107-0df15fea4903', 'Navratri Garba Night', '2026-10-17', '8:00 PM', 'Dharamshala courtyard', 'Festival', 'Garba and dandiya with live dhol for all ages.'],
        ];
        foreach ($events as [$photo, $title, $date, $time, $venue, $category, $description]) {
            Event::updateOrCreate(['title' => $title], [
                'photo' => $photo, 'event_date' => $date, 'event_time' => $time,
                'venue' => $venue, 'category' => $category, 'description' => $description,
            ]);
        }

        $businesses = [
            ['Shree Ganesh Pottery', 'Mahesh Bardiya', 'Handicrafts', 'Handmade diyas, matkas, kulhads and festival decor. Bulk orders for weddings and events.', 'Malharganj, Indore', '+91 00000 00001', '9 AM – 8 PM', true],
            ['Bardiya & Associates', 'Ramesh Bardiya', 'Finance', 'Chartered accountants — GST, income tax filing and audit for small businesses.', 'Vijay Nagar, Indore', '+91 00000 00002', '10 AM – 7 PM, Mon–Sat', true],
            ['Kavya Child Clinic', 'Dr. Kavita Bardiya', 'Healthcare', 'Paediatric consultation and vaccination. Evening OPD available.', 'Palasia, Indore', '+91 00000 00003', '5 PM – 9 PM', true],
            ['Deepak Electronics', 'Deepak Bardiya', 'Retail', 'Home appliances, mobiles and repairs with doorstep service.', 'Khajrana Road, Indore', '+91 00000 00004', '10 AM – 9 PM', false],
            ['Annapurna Sweets & Namkeen', 'Rajendra Bardiya', 'Food', 'Fresh Indori namkeen, festival sweet boxes and catering for small functions.', 'Rajwada, Indore', '+91 00000 00005', '8 AM – 10 PM', true],
            ['Shubh Tent & Decor', 'Rohit Bardiya', 'Events', 'Tent, lighting and floral decor for weddings and samaj functions.', 'Sudama Nagar, Indore', '+91 00000 00006', 'On call', false],
        ];
        foreach ($businesses as [$name, $owner, $category, $description, $address, $phone, $hours, $verified]) {
            Business::updateOrCreate(['name' => $name], [
                'owner' => $owner, 'category' => $category, 'description' => $description,
                'address' => $address, 'phone' => $phone, 'hours' => $hours, 'is_verified' => $verified,
            ]);
        }

        $slides = [
            ['॥ स्वागतम् ॥', 'One samaj, many families — rooted in Indore.', 'Festivals, seva and support for every Bardiya family in the city, gathered at the Prajapati Dharamshala.', 'Upcoming events', '/events', 'Become a member', '/membership', '1659352790654-058e9077a4f4', 'Families of the samaj gathered together'],
            ['॥ दीपावली मिलन ॥', 'Diwali Milan returns on 1 November.', 'Diyas, rangoli, a cultural evening and sneh bhoj for all families. Register your household today.', 'Event details', '/events', 'Volunteer', '/contact', '1757693350857-61d31a1b77bf', 'Rows of lit diyas for Diwali'],
            ['॥ प्रतिभा सम्मान ॥', 'Celebrating the achievers of our samaj.', "Nominate students who scored 80% or above for this year's Pratibha Samman Samaroh.", 'Send a nomination', '/contact', 'About the samaj', '/about', '1659352791239-6a796c124088', 'Samaj members congratulating achievers'],
        ];
        foreach ($slides as $i => [$greeting, $title, $text, $pLabel, $pUrl, $sLabel, $sUrl, $photo, $alt]) {
            HeroSlide::updateOrCreate(['title' => $title], [
                'greeting' => $greeting, 'text' => $text, 'primary_label' => $pLabel, 'primary_url' => $pUrl,
                'secondary_label' => $sLabel, 'secondary_url' => $sUrl, 'photo' => $photo, 'photo_alt' => $alt,
                'sort_order' => $i, 'is_active' => true,
            ]);
        }

        $gallery = [
            ['Holi Milan 2026', '1774160481090-42d8c33f0c9f'], ['Diwali diya rangoli', '1635192592106-77a5aacbe1a3'],
            ['Cultural programme on stage', '1617184003170-1f266c325ff3'], ['Seva volunteers', '1609253932702-796cbf3d3171'],
            ['Navratri garba night', '1603646315359-5f27fee071b8'], ['Sneh bhoj', '1517244683847-7456b63c5969'],
            ['Families at the annual sabha', '1659352787906-f809a3b9e86e'], ['Mahila Mandal', '1609253919256-74a3b8f1cd5e'],
        ];
        foreach ($gallery as $i => [$title, $photo]) {
            GalleryPhoto::updateOrCreate(['title' => $title], ['photo' => $photo, 'sort_order' => $i]);
        }

        $announcements = [
            ['Important', null, 'Membership renewal for 2027 is now open', '2026-10-10'],
            ['Seva', 'badge-green', 'Volunteers needed for the blood donation camp', '2026-10-05'],
            ['Notice', 'badge-gold', 'Dharamshala hall bookings — new contact person', '2026-09-28'],
        ];
        foreach ($announcements as [$label, $tone, $title, $date]) {
            Announcement::updateOrCreate(['title' => $title], ['label' => $label, 'tone' => $tone, 'published_on' => $date]);
        }

        $news = [
            ['42 students felicitated at Pratibha Samman', 'Families gathered to honour board-exam toppers and graduates.', '1659352791239-6a796c124088', 'Pratibha Samman', 'Pratibha Samman felicitation', '2026-09-15'],
            ['Dharamshala kitchen renovation completed', 'The community kitchen now serves up to 400 guests per function.', '1695568181440-aca4dac18650', 'Community kitchen', 'Food served from the community kitchen', '2026-08-15'],
            ['Mahila Mandal starts monthly health talks', 'Free sessions with doctors from the samaj on the first Sunday of every month.', '1609253919256-74a3b8f1cd5e', 'Mahila Mandal', 'Members of the Mahila Mandal', '2026-07-15'],
        ];
        foreach ($news as [$title, $summary, $photo, $label, $alt, $date]) {
            NewsItem::updateOrCreate(['title' => $title], [
                'summary' => $summary, 'photo' => $photo, 'photo_label' => $label, 'photo_alt' => $alt, 'published_on' => $date,
            ]);
        }
    }
}
