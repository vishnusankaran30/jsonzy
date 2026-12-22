<?php

declare(strict_types=1);

namespace Jsonzy;

/** All sentences, in English and Tamil. JSON words such as field and list stay in English. */
final class Text
{
    public const LANGUAGES = ['en' => 'English', 'ta' => 'தமிழ்'];

    private const WORDS = [
        // Results
        'verdict.breaks' => ['Yes, it will break.', 'ஆம், app உடையும்.'],
        'verdict.check' => ['Maybe. Check these changes.', 'உடையலாம். இவற்றை சரிபார்.'],
        'verdict.safe' => ['No, it is safe.', 'இல்லை, பாதுகாப்பானது.'],
        'level.breaks' => ['Breaks the app', 'App உடையும்'],
        'level.check' => ['Check it', 'சரிபார்'],
        'level.safe' => ['Safe', 'பாதுகாப்பு'],
        'why.removed' => ['The app still reads {name}, but it is gone.', 'App இன்னும் {name}-ஐ படிக்கும், ஆனால் அது இப்போது இல்லை.'],
        'fix.removed' => ['Keep the field for some time, and tell the people who use the API first.', 'கொஞ்ச நாள் இந்த field-ஐ வைத்திரு. API-ஐ பயன்படுத்துபவர்களுக்கு முதலில் சொல்.'],
        'why.renamed' => ['{name} is gone. It looks like its new name is {other}.', '{name} இப்போது இல்லை. அதன் புதிய பெயர் {other} போல தெரிகிறது.'],
        'fix.renamed' => ['Send both names for some time.', 'கொஞ்ச நாள் இரண்டு பெயர்களிலும் அனுப்பு.'],
        'why.type' => ['{name} was {old}, and now it is {new}.', '{name} முன்பு {old}, இப்போது {new}.'],
        'fix.type' => ['Keep the old type, or send the new one in a new field.', 'பழைய type-ஐ வைத்திரு, அல்லது புதியதை வேறு field-ல் அனுப்பு.'],
        'why.null' => ['{name} can be null now.', '{name} இப்போது null ஆக வரலாம்.'],
        'fix.null' => ['Make sure that the app can handle an empty value.', 'காலி மதிப்பு வந்தால் app சமாளிக்குமா என்று பார்.'],
        'why.optional' => ['{name} is missing in some items of the list.', 'List-ன் சில items-ல் {name} இல்லை.'],
        'fix.optional' => ['Send the field in every item, even when it is empty.', 'காலியாக இருந்தாலும் எல்லா items-லும் இந்த field-ஐ அனுப்பு.'],
        'why.format' => ['The format of {name} was {old}, and now it is {new}.', '{name}-ன் format முன்பு {old}, இப்போது {new}.'],
        'fix.format' => ['An app that parses this text can fail. Keep the old format.', 'இந்த text-ஐ பிரித்து படிக்கும் app தோல்வி அடையலாம். பழைய format-ஐ வைத்திரு.'],
        'why.decimal' => ['{name} was a whole number, and now it has a decimal part.', '{name} முன்பு முழு எண், இப்போது தசம எண்.'],
        'fix.decimal' => ['Java, Kotlin and Swift apps that read an integer can fail.', 'Integer ஆக படிக்கும் Java, Kotlin, Swift apps தோல்வி அடையலாம்.'],
        'why.unknown' => ['The new list is empty, so its items cannot be checked.', 'புதிய list காலியாக உள்ளது, அதனால் items-ஐ சரிபார்க்க முடியாது.'],
        'fix.unknown' => ['Paste a new response that has at least one item.', 'ஒரு item ஆவது உள்ள புதிய response-ஐ paste செய்.'],
        'why.added' => ['{name} is new. Old apps do not read it.', '{name} புதியது. பழைய apps இதை படிக்காது.'],
        'why.value' => ['Only the value of {name} is different.', '{name}-ன் மதிப்பு மட்டும் மாறியுள்ளது.'],
        'why.filled' => ['{name} was empty, and now it has a value.', '{name} முன்பு காலி, இப்போது மதிப்பு உள்ளது.'],
        // Types
        'type.text' => ['text', 'text'], 'type.integer' => ['a whole number', 'முழு எண்'], 'type.decimal' => ['a decimal number', 'தசம எண்'],
        'type.boolean' => ['true or false', 'true / false'], 'type.list' => ['a list', 'list'], 'type.object' => ['an object', 'object'],
        'type.null' => ['null', 'null'],
        // Input errors
        'error.empty' => ['Paste JSON here first.', 'முதலில் இங்கே JSON-ஐ paste செய்.'],
        'error.size' => ['This JSON is too large. The limit is 200 KB.', 'இந்த JSON மிகப் பெரியது. வரம்பு 200 KB.'],
        'error.depth' => ['This JSON has too many levels. The limit is 64.', 'இந்த JSON-ல் அதிக அடுக்குகள் உள்ளன. வரம்பு 64.'],
        'error.syntax' => ['This is not valid JSON. Check line {line}.', 'இது சரியான JSON இல்லை. வரி {line}-ஐ சரிபார்.'],
        'error.request' => ['Send a JSON object with "old" and "new", or "old_text" and "new_text".', '"old", "new" அல்லது "old_text", "new_text" உள்ள JSON object-ஐ அனுப்பு.'],
        'error.method' => ['Use POST.', 'POST பயன்படுத்து.'],
        'error.network' => ['The server did not answer. Try again.', 'Server பதில் தரவில்லை. மீண்டும் முயற்சி செய்.'],
        // Website
        'page.title' => ['Will this API change break your app?', 'இந்த API மாற்றம் உன் app-ஐ உடைக்குமா?'],
        'page.lead' => ['Paste the old and the new response. See what changed, and which changes are dangerous.', 'பழைய, புதிய response-ஐ paste செய். என்ன மாறியது, எது ஆபத்து என்று பார்.'],
        'page.example' => ['Example', 'உதாரணம்'],
        'page.old' => ['Old response', 'பழைய response'],
        'page.new' => ['New response', 'புதிய response'],
        'page.compare' => ['Compare', 'ஒப்பிடு'],
        'page.privacy' => ['Your JSON is compared in memory. This site does not save it.', 'உன் JSON memory-ல் மட்டும் ஒப்பிடப்படும். இந்த site அதை சேமிக்காது.'],
        'page.before' => ['Before', 'முன்'],
        'page.after' => ['After', 'பின்'],
        'page.slide' => ['Move from the old response to the new one', 'பழையதில் இருந்து புதியதுக்கு நகர்த்து'],
        'page.changes' => ['Changes', 'மாற்றங்கள்'],
        'page.none' => ['The two responses are the same.', 'இரண்டு responses-ம் ஒன்று தான்.'],
        'page.report' => ['Download report', 'Report-ஐ download செய்'],
        'page.cut' => ['The 3D tree shows {shown} of {all} fields. The list below has every change.', '3D மரம் {all}-ல் {shown} fields காட்டுகிறது. எல்லா மாற்றங்களும் கீழே உள்ளன.'],
        'page.no3d' => ['This browser cannot show the 3D tree. Every change is in the list below.', 'இந்த browser-ல் 3D மரம் வராது. எல்லா மாற்றங்களும் கீழே உள்ளன.'],
        'page.tree' => ['3D tree of the fields. The list below has the same changes as text.', 'Fields-ன் 3D மரம். அதே மாற்றங்கள் கீழே எழுத்தில் உள்ளன.'],
        'legend.removed' => ['Removed', 'நீக்கப்பட்டது'],
        'legend.type' => ['Type changed', 'Type மாறியது'],
        'legend.check' => ['Check it', 'சரிபார்'],
        'legend.added' => ['Added', 'புதியது'],
        'example.order' => ['Online order', 'Online order'],
        'example.users' => ['List of users', 'Users பட்டியல்'],
        'example.safe' => ['Safe change', 'பாதுகாப்பான மாற்றம்'],
        'report.title' => ['API change report', 'API மாற்ற report'],
    ];

    public function __construct(public readonly string $lang = 'en')
    {
    }

    public static function for(mixed $lang): self
    {
        return new self(is_string($lang) && isset(self::LANGUAGES[$lang]) ? $lang : 'en');
    }

    /** @param array<string, string> $values */
    public function get(string $key, array $values = []): string
    {
        $text = self::WORDS[$key][$this->lang === 'ta' ? 1 : 0];
        $replace = [];
        foreach ($values as $name => $value) {
            $replace['{' . $name . '}'] = $name === 'old' || $name === 'new' ? $this->type($value) : $value;
        }
        return strtr($text, $replace);
    }

    /** "integer / text" becomes "a whole number / text". A format such as YYYY-MM-DD stays as it is. */
    public function type(string $types): string
    {
        return implode(' / ', array_map(
            fn (string $t) => isset(self::WORDS["type.$t"]) ? $this->get("type.$t") : $t,
            explode(' / ', $types),
        ));
    }

    /** Texts that the JavaScript needs, for every language. */
    public static function forPage(): array
    {
        $all = [];
        foreach (array_keys(self::LANGUAGES) as $lang) {
            foreach (self::WORDS as $key => $_) {
                if (preg_match('/^(page|legend|example|level)\.|^error\.network$/', $key)) {
                    $all[$lang][$key] = (new self($lang))->get($key);
                }
            }
        }
        return $all;
    }

    /** @return array<string, array{string, string}> */
    public static function words(): array
    {
        return self::WORDS;
    }
}
