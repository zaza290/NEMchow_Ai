<?php

namespace App\Services;

class ChatIntentClassifier
{
    /** @return array{intent: string, budget: ?float} */
    public function classify(string $message): array
    {
        $text = mb_strtolower(trim($message));
        $budget = $this->budget($text);

        if ($this->matches($text, [
            '/^(?:hi|hello|hey|good morning|good afternoon|good evening|kumusta|kamusta|maayong buntag|maayong hapon|maayong gabii)(?:\s+(?:there|po|nemchow|how are you|kumusta|kamusta))*[!.?,\s]*$/u',
        ])) return ['intent' => 'greeting', 'budget' => null];

        if ($this->matches($text, [
            '/\b(how do i|where can i)\s+(?:check|view|see|find)\s+(?:my )?orders?\b/u',
            '/\b(paano ko|paano)\s+(?:tingnan|makita|check)\s+(?:ang )?(?:aking |ko )?orders?\b/u',
            '/\bunsaon nako pagtan-aw sa akong orders?\b/u',
        ])) return ['intent' => 'customer_account_help', 'budget' => null];

        if ($this->matches($text, [
            '/\b(my|our|ako|aking|among|akong)\s+orders?\b/u',
            '/\b(order status|track(ing)? (my )?order|asa na .*order|diin na .*order|kumusta .*order|status sa order|status ng order|nasaan .*order|asan .*order)\b/u',
            '/\bdelivery status\b/u',
        ])) return ['intent' => 'private_order_lookup', 'budget' => null];

        if ($this->matches($text, [
            '/\b(highest[- ]rated|best[- ]rated|top[- ]rated|highest rating|best rating|store ratings?|ratings? of (?:the )?stores?|pinakataas (?:og|ug) rating|pinakamataas na rating|pinakamataas ang rating|pinakataas og marka)\b/u',
            '/\b(recommend|suggest).{0,30}\b(rated|rating|stars?)\b/u',
        ])) return ['intent' => 'store_ratings', 'budget' => null];

        if (!$this->isAcademicProgramQuestion($text) && $this->matches($text, [
            '/\b(which store|what store|which shop|what shop)\b.{0,60}\b(sell|sells|has|have|offer|offers|carry|carries|stock|stocks|serve|serves)\b/u',
            '/\b(does|do) .{1,50}\b(sell|sells|have|has|offer|offers|carry|carries|stock|stocks|serve|serves)\b/u',
            '/\b(price of|how much is|how much does)\b/u',
        ])) return ['intent' => 'live_menu', 'budget' => null];

        if ($this->matches($text, [
            '/\b((?:can you )?introduce (?:me to )?(?:this )?(?:app|application)(?: to me)?|what is (?:this )?(?:application|app)|what is the name of (?:this )?app|what is nemchow(?: ai)?|name of (?:this )?app|unsa ni nga app|unsa ni nga application|para asa ang nemchow(?: ai)?|ano ang (?:purpose|gamit) ng (?:application|app)|ano ang nemchow(?: ai)?)\b/u',
        ])) return ['intent' => 'application_identity', 'budget' => null];

        if ($this->matches($text, [
            '/\b(what can i do here|what can (?:customers|users) do|what can i do (?:in|with|on) (?:this )?(?:app|application)|what (?:are|does) (?:the )?features|features of (?:this )?(?:app|application)|what does nemchow do|how does (?:this )?(?:app|application) work|unsa ang mahimo nako diri|unsa ang gamit ani nga app|para asa ni nga application|ano ang mga feature|ano ang puwedeng gawin dito|ano ang pwede kong gawin|ano ang magagawa ko)\b/u',
        ])) return ['intent' => 'application_features', 'budget' => null];

        if ($this->matches($text, [
            '/\b(store directory|store names|list (?:all )?(?:the )?(?:of )?stores?|all (?:the )?stores?|which stores?|what stores? (?:are )?available|where (?:are|is) (?:the )?stores?|where can i buy|show me (?:all )?(?:the )?(?:stores?|vendors?)|all vendors?|name of (?:all )?(?:the )?(?:stores?|vendors?)|saan (?:may|makakabili|ang mga tindahan)|anong mga (?:store|tindahan)|mga tindahan|asa (?:ang mga )?tindahan|asa nga (?:mga )?tindahan|unsa (?:nga )?(?:mga )?tindahan|ngalan sa tindahan|listahan ng tindahan|ilista ang mga tindahan)\b/u',
        ])) return ['intent' => 'store_directory', 'budget' => null];

        if ($this->matches($text, [
            '/\b(store|vendor|tindahan).{0,35}\b(description|details|hours|opening|location|address|services|information|impormasyon|oras|deskripsyon)\b/u',
            '/\b(what time does|when does) .{0,30}\b(open|close)\b/u',
        ])) return ['intent' => 'store_information', 'budget' => null];

        if ($budget !== null && $this->matches($text, [
            '/\b(buy|afford|get|mabili|mabibili|mapalit|makapalit|paliton|pagkaon|food|meal|snack|pagkaing)\b/u',
        ])) return ['intent' => 'budget_recommendation', 'budget' => $budget];

        if ($this->matches($text, [
            '/\b(algorithm|programming|code|coding|php|python|javascript|laravel|api|database|debug|software|function|variable|data structure)\b/u',
        ])) return ['intent' => 'programming_help', 'budget' => null];
        if ($this->matches($text, [
            '/\b(payment|pay|gcash|maya|cash|bayad|magbayad|pagbabayad|pagbayad|unsaon pagbayad)\b/u',
        ])) return ['intent' => 'payment_help', 'budget' => null];

        $institutionalAddress = $this->matches($text, [
            '/\b(nemsu|north eastern mindanao state university|main campus|tandag)\b.{0,45}\b(address|location|asa dapit|saan matatagpuan|nasaan)\b/u',
            '/\b(address|location|asa dapit|saan matatagpuan|nasaan)\b.{0,45}\b(nemsu|north eastern mindanao state university|main campus|tandag)\b/u',
        ]);
        $explicitDeliveryContext = $this->matches($text, ['/\b(delivery|deliver|checkout|pickup|pick up|pagdeliver|ihatod|ihatag|ihatod|asa ihatod)\b/u']);
        if ((!$institutionalAddress || $explicitDeliveryContext) && $this->matches($text, [
            '/\b(delivery|deliver|pickup|pick up|address|pagdeliver|ihatod|ihatag|asa ihatod)\b/u',
        ])) return ['intent' => 'delivery_help', 'budget' => null];

        if ($this->matches($text, [
            '/\b(how to order|place an order|checkout|cart|order food|multi[- ]store|multiple stores|different stores|unsaon pag order|unsaon pagpalit|paano umorder|paano mag order|mag-order|pag order|paano mag checkout|unsaon pag checkout)\b/u',
        ])) return ['intent' => 'ordering_help', 'budget' => null];

        if ($this->matches($text, [
            '/\b(vendor|vendor account|my store|vendor dashboard|inventory|stock adjustment|sales report|vendor help|unsaon sa tindahan|para sa vendor|tindahan ko)\b/u',
        ])) return ['intent' => 'vendor_help', 'budget' => null];

        if ($this->matches($text, [
            '/\b(admin|administrator|admin dashboard|admin help|manage users|system report|manage vendors|manage stores|para sa admin|unsa ang admin)\b/u',
        ])) return ['intent' => 'administrator_help', 'budget' => null];

        if ($this->matches($text, [
            '/\b(my account|account settings|profile|customer dashboard|order history|update my account|customer help|akong account|profile ko|account ko|impormasyon ng account)\b/u',
        ])) return ['intent' => 'customer_account_help', 'budget' => null];


        if ($this->matches($text, [
            '/\b(nemchow|chowzone|campus food platform|platform|register|sign in|login|how does this (?:app|service) work)\b/u',
        ])) return ['intent' => 'nemchow_faq', 'budget' => null];

        if ($this->isAcademicProgramQuestion($text)) return ['intent' => 'campus_information', 'budget' => null];

        if ($this->matches($text, [
            '/\b(menu|food|available|availability|in stock|price|prices|cost|how much|recommend|suggest|cheapest|affordable|pagkaon|ulam|presyo|magkano|menu|lami|kaon|sud-an)\b/u',
        ])) return ['intent' => 'live_menu', 'budget' => null];

        if ($this->isCampusInformationQuestion($text)) return ['intent' => 'campus_information', 'budget' => null];

        return ['intent' => 'general_knowledge', 'budget' => null];
    }

    private function isCampusInformationQuestion(string $text): bool
    {
        $hasTandagScope = $this->matches($text, ['/\b(tandag|main campus)\b/u']);
        $hasQuestionCue = $this->matches($text, [
            '/\b(what|where|when|which|who|is|does|do|tell|explain|about|may|naa|unsa|asa|ano|saan|nasaan|kailan|kanus-a|list|program|degree|course|programa|kurso|bs|ba|bpa|bscs|bsba|facility|facilities|building|address|history|mission|vision|misyon|bisyon)\b/u',
        ]);
        if ($hasTandagScope && $hasQuestionCue) {
            return true;
        }

        if ($this->matches($text, [
            '/\b(nemsu|university)\b.{0,35}\b(mission|vision|misyon|bisyon|history|origins|beginnings)\b/u',
            '/\b(mission|vision|misyon|bisyon|history|origins|beginnings)\b.{0,35}\b(nemsu|university)\b/u',
            '/\b(what|who|where|address|official identity|stands for|meaning|mean|full name|full form|acronym|ibig sabihin|kahulugan|pasabot)\b.{0,30}\bnemsu\b/u',
            '/\bnemsu\b.{0,30}\b(what|who|where|address|official identity|stands for|meaning|mean|full name|full form|acronym|ibig sabihin|kahulugan|pasabot)\b/u',
            '/\b(administration building|university board room|board\s*room|boardroom)\b/u',
        ])) {
            return true;
        }

        $namedProgram = $this->matches($text, [
            '/\b(economics|english language|filipino|political science|psychology|biology|mathematics|midwifery|environmental science|computer science|hospitality management|financial management|human resource management|marketing management|public administration)\b/u',
        ]);
        $programQuestion = $this->matches($text, [
            '/\b(program|degree|course|offered|offer|availability|available|bs|ba|bpa|bscs|bsba|programa|kurso|batsilyer)\b/u',
        ]);

        return $namedProgram && ($programQuestion || $hasTandagScope);
    }

    private function isAcademicProgramQuestion(string $text): bool
    {
        $hasCampusScope = $this->matches($text, ['/\b(nemsu|tandag|main campus)\b/u']);
        $hasAcademicNoun = $this->matches($text, [
            '/\b(program|programs|degree|degrees|course|courses|programa|kurso)\b/u',
        ]);
        $hasNamedProgram = $this->matches($text, [
            '/\b(bscs|bsba|bpa|bshm|economics|english language|filipino|political science|psychology|biology|mathematics|midwifery|environmental science|computer science|hospitality management|financial management|human resource management|marketing management|public administration)\b/u',
        ]);
        $hasAcademicAvailabilityCue = $this->matches($text, [
            '/\b(is|does|offer|offered|availability|available|may|naa|which|what|compare|programa|kurso)\b/u',
        ]);
        $foodContext = $this->matches($text, [
            '/\b(food|menu|menus|item|items|stock|siomai|pagkaon|ulam|lami|kaon|sud-an)\b/u',
        ]);

        return $hasCampusScope
            && ($hasAcademicNoun || ($hasNamedProgram && $hasAcademicAvailabilityCue))
            && !$foodContext;
    }

    private function budget(string $text): ?float
    {
        $patterns = [
            '/(?:₱|php|pesos?|piso|pisos)\s*([0-9]+(?:\.[0-9]{1,2})?)/u',
            '/([0-9]+(?:\.[0-9]{1,2})?)\s*(?:pesos?|php|₱|piso|pisos)\b/u',
        ];
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $text, $match) && (float) $match[1] > 0 && (float) $match[1] <= 100000) {
                return round((float) $match[1], 2);
            }
        }
        return null;
    }

    private function matches(string $text, array $patterns): bool
    {
        foreach ($patterns as $pattern) if (preg_match($pattern, $text)) return true;
        return false;
    }
}
