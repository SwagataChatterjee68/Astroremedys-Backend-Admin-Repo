<?php

namespace App\Support;

/**
 * Hindi wording for the Kundali PDF. Texts without a translation here are left as they are.
 */
class KundaliHindi
{
    private const PLANET_NAMES = [
        'Sun' => ['सूर्य', 'रवि'],
        'Moon' => ['चंद्र', 'चन्द्र', 'चंद्रमा', 'चन्द्रमा'],
        'Mars' => ['मंगल'],
        'Mercury' => ['बुध'],
        'Jupiter' => ['गुरु', 'बृहस्पति'],
        'Venus' => ['शुक्र'],
        'Saturn' => ['शनि'],
        'Rahu' => ['राहु', 'राहू'],
        'Ketu' => ['केतु', 'केतू'],
    ];

    private const TEXT = [
        // Signs
        'Aries' => 'मेष', 'Taurus' => 'वृषभ', 'Gemini' => 'मिथुन', 'Cancer' => 'कर्क', 'Leo' => 'सिंह', 'Virgo' => 'कन्या',
        'Libra' => 'तुला', 'Scorpio' => 'वृश्चिक', 'Sagittarius' => 'धनु', 'Capricorn' => 'मकर', 'Aquarius' => 'कुंभ', 'Pisces' => 'मीन',
        'Ascendant' => 'लग्न',
        // Nakshatras
        'Ashwini' => 'अश्विनी', 'Bharani' => 'भरणी', 'Krittika' => 'कृत्तिका', 'Rohini' => 'रोहिणी', 'Mrigashira' => 'मृगशिरा',
        'Mrigasira' => 'मृगशिरा', 'Ardra' => 'आर्द्रा', 'Punarvasu' => 'पुनर्वसु', 'Pushya' => 'पुष्य', 'Ashlesha' => 'आश्लेषा',
        'Magha' => 'मघा', 'Purva Phalguni' => 'पूर्वा फाल्गुनी', 'Uttara Phalguni' => 'उत्तरा फाल्गुनी', 'Hasta' => 'हस्त',
        'Chitra' => 'चित्रा', 'Swati' => 'स्वाति', 'Vishakha' => 'विशाखा', 'Anuradha' => 'अनुराधा', 'Jyeshtha' => 'ज्येष्ठा',
        'Mula' => 'मूल', 'Moola' => 'मूल', 'Purva Ashadha' => 'पूर्वाषाढ़ा', 'Uttara Ashadha' => 'उत्तराषाढ़ा', 'Shravana' => 'श्रवण',
        'Dhanishta' => 'धनिष्ठा', 'Dhanishtha' => 'धनिष्ठा', 'Shatabhisha' => 'शतभिषा', 'Purva Bhadrapada' => 'पूर्वा भाद्रपद',
        'Uttara Bhadrapada' => 'उत्तरा भाद्रपद', 'Revati' => 'रेवती',
        // Attribute values
        'Male' => 'पुरुष', 'Female' => 'महिला', 'Other' => 'अन्य', 'Yes' => 'हाँ', 'No' => 'नहीं',
        'Deva' => 'देव', 'Dev' => 'देव', 'Manushya' => 'मनुष्य', 'Manav' => 'मनुष्य', 'Rakshasa' => 'राक्षस', 'Rakshas' => 'राक्षस',
        'Adi' => 'आदि', 'Madhya' => 'मध्य', 'Antya' => 'अंत्य',
        'Brahmin' => 'ब्राह्मण', 'Kshatriya' => 'क्षत्रिय', 'Vaishya' => 'वैश्य', 'Shudra' => 'शूद्र',
        'Gold' => 'स्वर्ण', 'Silver' => 'रजत', 'Copper' => 'ताम्र', 'Iron' => 'लौह',
        'Fire' => 'अग्नि', 'Earth' => 'पृथ्वी', 'Air' => 'वायु', 'Water' => 'जल',
        'Ruby' => 'माणिक्य', 'Pearl' => 'मोती', 'Red Coral' => 'लाल मूंगा', 'Emerald' => 'पन्ना', 'Yellow Sapphire' => 'पीला पुखराज',
        'Diamond' => 'हीरा', 'Blue Sapphire' => 'नीलम', 'Hessonite' => 'गोमेद', "Cat's Eye" => 'लहसुनिया',
        'Shudra (Servant)' => 'शूद्र', 'Loha (Iron)' => 'लौह', 'Vanachara (Wild)' => 'वनचर', 'Jalachara (Water)' => 'जलचर',
        'Chatushpada (Quadruped)' => 'चतुष्पद', 'Manushya (Human)' => 'मनुष्य', 'Keeta (Insect)' => 'कीट',
        'Ashwa (Horse)' => 'अश्व', 'Gaja (Elephant)' => 'गज', 'Mesha (Sheep)' => 'मेष', 'Sarpa (Serpent)' => 'सर्प', 'Shwana (Dog)' => 'श्वान',
        'Marjara (Cat)' => 'मार्जार', 'Mushaka (Rat)' => 'मूषक', 'Gau (Cow)' => 'गौ', 'Mahisha (Buffalo)' => 'महिष', 'Vyaghra (Tiger)' => 'व्याघ्र',
        'Mriga (Deer)' => 'मृग', 'Vanara (Monkey)' => 'वानर', 'Nakula (Mongoose)' => 'नकुल', 'Simha (Lion)' => 'सिंह',
        // Labels
        'Compact Edition (~10 Pages)' => 'संक्षिप्त संस्करण', 'Standard Edition (~30 Pages)' => 'मानक संस्करण',
        'Comprehensive Edition (~60 Pages)' => 'विस्तृत संस्करण',
        'Name' => 'नाम', 'Basic Kundli & Astrological Attributes' => 'मूल कुंडली एवं ज्योतिषीय विवरण',
        'Ascendant (Lagna)' => 'लग्न', 'Ascendant Nakshatra' => 'लग्न नक्षत्र', 'Moon Sign (Rasi)' => 'चंद्र राशि',
        'Rasi Lord' => 'राशि स्वामी', 'Sun Sign' => 'सूर्य राशि', 'Nakshatra & Pada' => 'नक्षत्र एवं चरण',
        'Nakshatra Lord' => 'नक्षत्र स्वामी', 'Tithi' => 'तिथि', 'Yoga' => 'योग', 'Karana' => 'करण', 'Gana' => 'गण', 'Nadi' => 'नाड़ी',
        'Varna' => 'वर्ण', 'Vashya' => 'वश्य', 'Yoni' => 'योनि', 'Paya' => 'पाया', 'Tatva (Element)' => 'तत्व',
        'Name Alphabet' => 'नाम अक्षर', 'Life Stone' => 'जीवन रत्न', 'Lucky Stone' => 'भाग्य रत्न', 'Fortune Stone' => 'शुभ रत्न',
        'Life Stone:' => 'जीवन रत्न:', 'Lucky Stone:' => 'भाग्य रत्न:', 'Fortune Stone:' => 'शुभ रत्न:',
        'Planet' => 'ग्रह', 'Degree' => 'अंश', 'Zodiac' => 'राशि', 'House' => 'भाव', 'Nakshatra' => 'नक्षत्र', 'Lord' => 'स्वामी',
        'Retro' => 'वक्री', 'Sign' => 'राशि', 'Total' => 'योग', 'TOTAL' => 'योग', 'Gem:' => 'रत्न:', 'Color:' => 'रंग:', 'Number:' => 'अंक:', 'Alphabet:' => 'अक्षर:',
        'Chart image unavailable.' => 'कुंडली चित्र उपलब्ध नहीं है।',
        'Mangal Dosh:' => 'मंगल दोष:', 'Kaalsarp Dosh:' => 'कालसर्प दोष:', 'Pitra Dosh:' => 'पितृ दोष:', 'Manglik Dosh:' => 'मांगलिक दोष:',
        'Present' => 'उपस्थित', 'Not Present' => 'उपस्थित नहीं', 'Not available' => 'उपलब्ध नहीं', 'Remedies:' => 'उपाय:',
        'General Overview:' => 'सामान्य परिचय:', 'Personality & Character:' => 'व्यक्तित्व एवं चरित्र:',
        'Career & Finances:' => 'करियर एवं धन:', 'Health & Vitality:' => 'स्वास्थ्य एवं ऊर्जा:', 'Relationships:' => 'संबंध:',
        'Your ascendant shapes your core temperament, physical vitality, and approach to life decisions.' => 'आपका लग्न आपके मूल स्वभाव, शारीरिक ऊर्जा और जीवन के निर्णय लेने के ढंग को दर्शाता है।',
        'Mahadasha Planet' => 'महादशा ग्रह', 'Start Date' => 'आरंभ तिथि', 'End Date' => 'समाप्ति तिथि', 'Duration' => 'अवधि',
        'Mahadasha data unavailable.' => 'महादशा की जानकारी उपलब्ध नहीं है।',
        'Vimshottari Antardasha Sub-Periods' => 'विंशोत्तरी अंतर्दशा', 'Antardasha' => 'अंतर्दशा',
        'Generated by AstroRemedy • Precision Vedic Astrology Dashboards' => 'AstroRemedy द्वारा निर्मित • वैदिक ज्योतिष रिपोर्ट',
        // Planet report fields
        'Name:' => 'नाम:', 'Full Name:' => 'पूरा नाम:', 'Zodiac:' => 'राशि:', 'Sign:' => 'राशि:', 'House:' => 'भाव:', 'Nakshatra:' => 'नक्षत्र:',
        'Zodiac Lord:' => 'राशि स्वामी:', 'SignLord:' => 'राशि स्वामी:', 'Nakshatra Lord:' => 'नक्षत्र स्वामी:', 'NakshatraLord:' => 'नक्षत्र स्वामी:',
        'Nakshatra Pada:' => 'नक्षत्र चरण:', 'Basic Avastha:' => 'अवस्था:', 'Planet Awastha:' => 'अवस्था:', 'Awastha:' => 'अवस्था:', 'Lord Status:' => 'स्वामी की स्थिति:',
        // Charts
        'D1 - Lagna (Rasi) Chart' => 'D1 - लग्न कुंडली', 'D2 - Hora Chart (Wealth)' => 'D2 - होरा कुंडली (धन)',
        'D3 - Drekkana Chart (Siblings & Courage)' => 'D3 - द्रेष्काण कुंडली (भाई-बहन एवं साहस)',
        'D4 - Chaturthamsa Chart (Fortune & Property)' => 'D4 - चतुर्थांश कुंडली (भाग्य एवं संपत्ति)',
        'D7 - Saptamsa Chart (Progeny)' => 'D7 - सप्तांश कुंडली (संतान)', 'D9 - Navamsa Chart (Marriage & Dharma)' => 'D9 - नवांश कुंडली (विवाह एवं धर्म)',
        'D10 - Dasamsa Chart (Career & Status)' => 'D10 - दशांश कुंडली (करियर एवं प्रतिष्ठा)', 'D12 - Dwadasamsa Chart (Parents)' => 'D12 - द्वादशांश कुंडली (माता-पिता)',
        'D16 - Shodasamsa Chart (Vehicles & Comforts)' => 'D16 - षोडशांश कुंडली (वाहन एवं सुख)', 'D20 - Vimsamsa Chart (Spiritual Progress)' => 'D20 - विंशांश कुंडली (आध्यात्मिक उन्नति)',
        'D24 - Chaturvimsamsa Chart (Education)' => 'D24 - चतुर्विंशांश कुंडली (शिक्षा)', 'D27 - Nakshatramsa Chart (Strengths)' => 'D27 - नक्षत्रांश कुंडली (बल)',
        'D30 - Trimsamsa Chart (Misfortunes)' => 'D30 - त्रिंशांश कुंडली (कष्ट)', 'D40 - Khavedamsa Chart (Maternal Legacy)' => 'D40 - खवेदांश कुंडली (मातृ पक्ष)',
        'D45 - Akshavedamsa Chart (Paternal Legacy)' => 'D45 - अक्षवेदांश कुंडली (पितृ पक्ष)', 'D60 - Shashtiamsa Chart (Past Karma)' => 'D60 - षष्ट्यंश कुंडली (पूर्व कर्म)',
        // Large edition
        'Bhava (House) & Life Area Guidance' => 'भाव एवं जीवन क्षेत्र मार्गदर्शन',
        '1st House (Tanu Bhava) - Self, Personality & Vitality' => 'प्रथम भाव (तनु भाव) - स्वयं, व्यक्तित्व एवं ऊर्जा',
        '2nd House (Dhana Bhava) - Wealth, Family & Speech' => 'द्वितीय भाव (धन भाव) - धन, परिवार एवं वाणी',
        '3rd House (Sahaja Bhava) - Courage, Siblings & Communication' => 'तृतीय भाव (सहज भाव) - साहस, भाई-बहन एवं संवाद',
        '4th House (Sukha Bhava) - Home, Mother & Emotional Peace' => 'चतुर्थ भाव (सुख भाव) - घर, माता एवं मानसिक शांति',
        '5th House (Putra Bhava) - Intelligence, Creativity & Children' => 'पंचम भाव (पुत्र भाव) - बुद्धि, सृजन एवं संतान',
        '6th House (Ari Bhava) - Health, Service & Overcoming Obstacles' => 'षष्ठ भाव (अरि भाव) - स्वास्थ्य, सेवा एवं बाधाओं पर विजय',
        '7th House (Yuvati Bhava) - Marriage, Partnerships & Business' => 'सप्तम भाव (युवती भाव) - विवाह, साझेदारी एवं व्यापार',
        '8th House (Randhra Bhava) - Transformation, Longevity & Occult' => 'अष्टम भाव (रंध्र भाव) - परिवर्तन, आयु एवं गूढ़ विद्या',
        '9th House (Dharma Bhava) - Fortune, Higher Learning & Travel' => 'नवम भाव (धर्म भाव) - भाग्य, उच्च शिक्षा एवं यात्रा',
        '10th House (Karma Bhava) - Career, Authority & Reputation' => 'दशम भाव (कर्म भाव) - करियर, अधिकार एवं प्रतिष्ठा',
        '11th House (Labha Bhava) - Gains, Networks & Aspirations' => 'एकादश भाव (लाभ भाव) - लाभ, संपर्क एवं आकांक्षाएँ',
        '12th House (Vyaya Bhava) - Spirituality, Foreign Lands & Liberation' => 'द्वादश भाव (व्यय भाव) - अध्यात्म, विदेश एवं मोक्ष',
        'Gemstone, Mantra & Lifestyle Recommendations' => 'रत्न, मंत्र एवं जीवनशैली के सुझाव',
        'Rasi Lord & Nakshatra Lord Alignment:' => 'राशि स्वामी एवं नक्षत्र स्वामी:',
        // Remedies written in AstrologyApiService
        'Chant the Mangal Gayatri Mantra or Hanuman Chalisa every Tuesday.' => 'प्रत्येक मंगलवार को मंगल गायत्री मंत्र या हनुमान चालीसा का पाठ करें।',
        'Offer red flowers and sindoor to Lord Hanuman.' => 'हनुमान जी को लाल फूल और सिंदूर अर्पित करें।',
        'Observe fasting on Tuesdays if suitable.' => 'यदि संभव हो तो मंगलवार का व्रत रखें।',
        'Continue regular prayers for peace and harmony.' => 'सुख-शांति के लिए नियमित प्रार्थना करते रहें।',
        'Worship Lord Shiva regularly and perform Jalabhishek with pure water and milk.' => 'भगवान शिव की नियमित पूजा करें और शुद्ध जल एवं दूध से जलाभिषेक करें।',
        'Chant Maha Mrityunjaya Mantra 108 times daily.' => 'प्रतिदिन 108 बार महामृत्युंजय मंत्र का जाप करें।',
        'Offer prayers to Lord Shiva on Mondays and on Maha Shivratri.' => 'सोमवार और महाशिवरात्रि को भगवान शिव की पूजा करें।',
        'Offer water to the Banyan and Peepal trees regularly.' => 'बरगद और पीपल के वृक्ष को नियमित रूप से जल अर्पित करें।',
        'Perform Anna Daan (donate food to the needy and cows) on Amavasya.' => 'अमावस्या पर अन्नदान करें (जरूरतमंदों और गायों को भोजन दें)।',
        'Offer tarpan to ancestors during Pitru Paksha.' => 'पितृ पक्ष में पूर्वजों को तर्पण दें।',
    ];

    private const DOSHAS = [
        'mangalDosh' => 'मंगल दोष', 'manglikDosh' => 'मांगलिक दोष', 'kaalsarpDosh' => 'कालसर्प दोष', 'pitraDosh' => 'पितृ दोष',
    ];

    public static function text(string $text): string
    {
        $trimmed = trim($text);
        foreach (self::PLANET_NAMES as $english => $names) {
            if (strcasecmp($trimmed, $english) === 0) {
                return $names[0];
            }
        }

        return self::TEXT[$trimmed] ?? $text;
    }

    /** Every spelling of a planet, lower case, to find its row in English or Hindi provider data. */
    public static function planetNames(string $planet): array
    {
        return array_merge([strtolower($planet)], self::PLANET_NAMES[$planet] ?? []);
    }

    /** Dosha results come from an English-only provider: word them in Hindi. */
    public static function prepare(array $data): array
    {
        foreach (self::DOSHAS as $key => $title) {
            if (!isset($data['dosha'][$key]) || !is_array($data['dosha'][$key])) {
                continue;
            }
            $dosha = &$data['dosha'][$key];
            if (!preg_match('/\p{Devanagari}/u', (string) ($dosha['message'] ?? ''))) {
                $percentage = is_numeric($dosha['percentage'] ?? null) && $dosha['percentage'] > 0 ? ' (' . round((float) $dosha['percentage'], 2) . '%)' : '';
                $dosha['message'] = !empty($dosha['present'])
                    ? "आपकी कुंडली में {$title} उपस्थित है{$percentage}।"
                    : "आपकी कुंडली में {$title} उपस्थित नहीं है।";
            }
            $dosha['remedies'] = array_map(fn ($item) => self::text((string) $item), array_filter((array) ($dosha['remedies'] ?? []), 'is_scalar'));
            unset($dosha);
        }

        return $data;
    }

    /** Translate the text between tags of the rendered report. */
    public static function html(string $html): string
    {
        $body = strpos($html, '<body>') ?: 0;

        return substr($html, 0, $body) . preg_replace_callback('/>([^<>]*[A-Za-z][^<>]*)</', function ($match) {
            $text = trim(preg_replace('/\s+/u', ' ', html_entity_decode($match[1], ENT_QUOTES | ENT_HTML5, 'UTF-8')));

            // Keep the space between a label and its value
            return '>' . (ctype_space($match[1][0]) ? ' ' : '') . e(self::sentence($text)) . (ctype_space(substr($match[1], -1)) ? ' ' : '') . '<';
        }, substr($html, $body));
    }

    private static function sentence(string $text): string
    {
        $translated = self::text($text);
        if ($translated !== $text) {
            return $translated;
        }

        if (preg_match('/^(.+) Mahadasha — Antardasha$/u', $text, $m)) {
            return self::text($m[1]) . ' महादशा — अंतर्दशा';
        }
        if (preg_match('/^(.+) — Detailed Planetary Analysis$/u', $text, $m)) {
            return self::text($m[1]) . ' — विस्तृत ग्रह विश्लेषण';
        }
        if (preg_match('/^Detailed planetary placement summary for (.+) is included in the planetary positions table\.$/u', $text, $m)) {
            return self::text($m[1]) . ' की स्थिति का विवरण ग्रह स्थिति तालिका में दिया गया है।';
        }
        if (preg_match('/^(.+) \(Pada (.+)\)$/u', $text, $m)) {
            return self::text($m[1]) . ' (चरण ' . $m[2] . ')';
        }
        if (preg_match("/^In Vedic Astrology, this house governs key karmic patterns in (.+)'s natal chart \((.+) Ascendant, (.+) Rasi\)\./u", $text, $m)) {
            return "वैदिक ज्योतिष के अनुसार यह भाव {$m[1]} की जन्म कुंडली (लग्न: " . self::text($m[2]) . ', राशि: ' . self::text($m[3]) . ') में कर्म के प्रमुख पक्षों को दर्शाता है। ग्रहों के गोचर और विंशोत्तरी महादशा इस भाव के फलों को सक्रिय करते हैं और समय के साथ अवसर एवं सीख देते हैं।';
        }
        if (preg_match('/^Your Moon is placed in (.+) \((.+) Nakshatra, ruled by (.+)\)\. Regular meditation/u', $text, $m)) {
            return 'आपका चंद्रमा ' . self::text($m[1]) . ' राशि में है (नक्षत्र: ' . self::text($m[2]) . ', स्वामी: ' . self::text($m[3]) . ')। नियमित ध्यान, लग्न और चंद्र राशि के स्वामी से जुड़े दिनों में दान, तथा अनुकूल महादशा के अनुसार किए गए कार्य दीर्घकालिक सुख और उन्नति में सहायक होते हैं।';
        }
        // Label followed by its translated heading, e.g. "अष्टकवर्ग अंक (Sarvashtakvarga)" or "लग्न भविष्यवाणी (Leo)"
        if (preg_match('/^(\P{Latin}+) \(([A-Za-z ]+)\)$/u', $text, $m)) {
            return $m[2] === 'Sarvashtakvarga' ? $m[1] : $m[1] . ' (' . self::text($m[2]) . ')';
        }
        // Dates: "14 May 1990"
        return preg_replace_callback('/^(\d{1,2}) (Jan|Feb|Mar|Apr|May|Jun|Jul|Aug|Sep|Oct|Nov|Dec) (\d{4})$/', fn ($m) => $m[1] . ' ' . [
            'Jan' => 'जनवरी', 'Feb' => 'फ़रवरी', 'Mar' => 'मार्च', 'Apr' => 'अप्रैल', 'May' => 'मई', 'Jun' => 'जून',
            'Jul' => 'जुलाई', 'Aug' => 'अगस्त', 'Sep' => 'सितंबर', 'Oct' => 'अक्टूबर', 'Nov' => 'नवंबर', 'Dec' => 'दिसंबर',
        ][$m[2]] . ' ' . $m[3], $text);
    }
}
