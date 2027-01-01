<?php

declare(strict_types=1);

namespace Mitalteli\Webtrees\Chart\EnhancedFamilyBookChart;

use Fisharebest\Webtrees\I18N;

class Util
{
    /** @var array<string, array<string, string>> */
    private static $countriesCache = [];
    private static $countriesIsoToName = [];

    /**
     * Strip whitespace (or other UTF-8 characters) from the beginning and end of a string.
     * Compatible with PHP 7.4 up to 8.6.
     *
     * @param string      $string     The string that will be trimmed.
     * @param string|null $characters Optional list of UTF-8 characters to strip.
     *
     * @return string The trimmed string.
     */
    public static function trimUtf8(string $string, ?string $characters = null): string
    {
        // Use the native C implementation when available (PHP 8.4+)
        if (function_exists('mb_trim')) {
            return mb_trim($string, $characters);
        }

        // Default behavior: strip Unicode separators, standard whitespace, NUL, and vertical tab
        if ($characters === null) {
            return preg_replace('/^[\p{Z}\s\x00\x0B]+|[\p{Z}\s\x00\x0B]+$/u', '', $string) ?? $string;
        }

        // Return early if an empty character mask is provided
        if ($characters === '') {
            return $string;
        }

        // Escape special regex characters in the custom mask
        $quoted = preg_quote($characters, '/');

        return preg_replace("/^[{$quoted}]+|[{$quoted}]+$/u", '', $string) ?? $string;
    }

    /**
     * Returns an abbreviated version of the PLAC string.
     * Taken from https://github.com/Neriderc/GVExport/blob/f5737ad66e5a7669cd4bd50d9efffb9e7ee1aa83/app/Dot.php#L1519 and modified variable names, arguments, removed $settings and handle OPTION_UNCHANGED_PLACE_NAME option that doeas what OPTION_FULL_PLACE_NAME does in GVExport (without changing the place name at all: the full place name is kept as it is in the GEDCOM), and added OPTION_FULL_PLACE_NAME option that does changes the country when comes in a 2 or 3 letter ISO code, but keeps the rest of the place name untouched.
     *
     * @param	string $place_long Place string in long format (Town,County,State/Region,Country)
     * @return	string	The abbreviated place name
     */
    public static function getAbbreviatedPlace(string $place_long, int $place_format): string
    {
        // If chose no abbreviating, then return string untouched
        if ($place_format == EnhancedFamilyBookChartModule::OPTION_UNCHANGED_PLACE_NAME) {
            return $place_long;
        }

        $htmlBefore = '';
        $htmlAfter = '';
        if ( preg_match('@^(<[^>]+?>)(.*)(</[^>]+?>)$@', $place_long, $matches) ) {
            $htmlBefore = $matches[1];
            $place_long = $matches[2];
            $htmlAfter = $matches[3];
        }
        
        // Cut the place name up into pieces using the commas
        $place_chunks = explode(",", $place_long);
        $place = "";
        $chunk_count = count($place_chunks);
        $abbreviating_country = !($chunk_count == 1 && ($place_format == EnhancedFamilyBookChartModule::OPTION_2_LETTER_ISO || $place_format == EnhancedFamilyBookChartModule::OPTION_3_LETTER_ISO));

        // A place made only of a country code is also shown with the full name of the country
        if ($place_format == EnhancedFamilyBookChartModule::OPTION_CITY_AND_COUNTRY && $chunk_count == 1) {
            $country = self::getIsoCountry(self::trimUtf8($place_long));
            if ($country !== self::trimUtf8($place_long)) {
                return $htmlBefore . self::translatePlace($country) . $htmlAfter;
            }
        }

        // Choose to only change any ISO country code to the full name of the country, but keep the rest of the place name untouched
        if ($place_format == EnhancedFamilyBookChartModule::OPTION_FULL_PLACE_NAME) {
            if ($chunk_count === 1) {
                $country = self::getIsoCountry(self::trimUtf8($place_long));
                if ($country !== self::trimUtf8($place_long)) {
                    return $htmlBefore . self::translatePlace($country) . $htmlAfter;
                }
            }

            if (!empty($place_chunks[$chunk_count - 1]) && ($chunk_count > 1)) {
                $allButCountry = implode(',', array_slice($place_chunks, 0, $chunk_count - 1));
                if (!empty($allButCountry)) {
                    $allButCountry .= ", ";
                }
                $country = self::getIsoCountry(self::trimUtf8($place_chunks[$chunk_count - 1]));
                return $htmlBefore . $allButCountry . self::translatePlace($country) . $htmlAfter;
            }
        }

        // Add city to our return string
        if (!empty($place_chunks[0]) && $abbreviating_country) {
            $place .= self::trimUtf8($place_chunks[0]);

            if ($place_format == EnhancedFamilyBookChartModule::OPTION_CITY_ONLY) {
                return $htmlBefore . $place . $htmlAfter;
            }
        }

        // Chose to keep just the first and last sections
        if ($place_format == EnhancedFamilyBookChartModule::OPTION_CITY_AND_COUNTRY) {
            if (!empty($place_chunks[$chunk_count - 1]) && ($chunk_count > 1)) {
                if (!empty($place)) {
                    $place .= ", ";
                }
				// Add last section, but convert to full name if it's ISO
				$country = self::getIsoCountry(self::trimUtf8($place_chunks[$chunk_count - 1]));
				// Translate city/country combo if translation available in webtrees, else just translate country
				if ($place . $country === self::translatePlace($place . $country)) {
					return $htmlBefore . $place . self::translatePlace($country) . $htmlAfter;
				}
                return $htmlBefore . self::translatePlace($place . $country) . $htmlAfter;
            }
        }

        /* Otherwise, we have chosen one of the ISO code options */
        switch ($place_format) {
            case EnhancedFamilyBookChartModule::OPTION_2_LETTER_ISO:
                $code = "iso2";
                break;
            case EnhancedFamilyBookChartModule::OPTION_3_LETTER_ISO:
                $code = "iso3";
                break;
            default:
                return $htmlBefore . $place_long . $htmlAfter;
        }

        /* It's possible the place name string was blank, meaning our return variable is
               still blank. We don't want to add a comma if that's the case. */
        if (!empty($place) && !empty($place_chunks[$chunk_count - 1]) && ($chunk_count > 1)) {
            $place .= ", ";
        }

        $place .= self::getCountryIso(self::trimUtf8($place_chunks[$chunk_count - 1]), $chunk_count, $code);
        return $htmlBefore . $place . $htmlAfter;
    }
    /**
     * I18N::translate() runs sprintf() on the text, so a place containing a sprintf placeholder must not be translated.
     */
    private static function translatePlace(string $text): string
    {
        return self::isValidI18NFormat($text, /*$maxArgs*/ 0) === true ? I18N::translate($text) : $text;
    }

    /**
     * The text used to search the country lists: webtrees gives the place already escaped for HTML.
     */
    private static function lookupKey(string $text): string
    {
        return self::trimUtf8(html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    /**
     * Taken from https://github.com/Neriderc/GVExport/blob/cce8a4b8d7b4cedfd93b401153a5a431870e6434/app/Dot.php#L1688
     */
	private static function getIsoCountry(string $countryName): string
	{
        $countryNames = self::loadCountryDataFileToNameArray();
		/* Look up our country code in the array of country codes.
           It must be an exact match, or it won't be converted to the country name. */
        if (isset($countryNames[strtoupper(self::lookupKey($countryName))])) {
            return $countryNames[strtoupper(self::lookupKey($countryName))];
        }
		// We didn't find country in the abbreviation list, so just add the full country name
		return self::trimUtf8($countryName);
	}
    /**
     * Taken from https://github.com/Neriderc/GVExport/blob/cce8a4b8d7b4cedfd93b401153a5a431870e6434/app/Dot.php#L1699
     */
	private static function getCountryIso($country, $chunk_count, $isoCode) {
        $countries = self::loadCountryDataFile($isoCode);

		// Our country might have been stored as a country code, in this case we should convert
		// to the country, then convert back to the code. This allows conversion from 2 to 3 or
		// 3 to 2 character ISO codes
		$country = self::getIsoCountry($country);
		
		/* Look up our country in the array of country names.
           It must be an exact match, or it won't be abbreviated to the country code. */
        if (isset($countries[mb_strtolower(self::lookupKey($country), 'UTF-8')])) {
            return $countries[mb_strtolower(self::lookupKey($country), 'UTF-8')];
        }
		// We didn't find country in the abbreviation list, so just add the full country name
		if (!empty($country)) {
			return self::trimUtf8($country);
		}
		return '';
	}

    /**
     * Loads country data from JSON file
     * Taken from https://github.com/Neriderc/GVExport/blob/c924040d89ff03bac9e7d8c8f28149f48d01708e/app/Utils.php#L99 removed $settings argument, modified variable names and added cache-like static variable to avoid loading the file multiple times
     * Data comes from https://github.com/stefangabos/world_countries
     *
     * @param $type
     * @return array|false
     */
    private static function loadCountryDataFile($type) {
        if (isset(self::$countriesCache[$type])) {
            return self::$countriesCache[$type];
        }

        switch ($type) {
            case 'iso2':
                $string = file_get_contents(dirname(__FILE__) . "/../resources/data/CountryRegionCodes2Char.json");
                break;
            case 'iso3':
                $string = file_get_contents(dirname(__FILE__) . "/../resources/data/CountryRegionCodes3Char.json");
                break;
            default:
                return false;
        }

        $json = json_decode($string, true);
        $countries = [];
        foreach ($json as $row => $value) {
            $countries[mb_strtolower($row, 'UTF-8')] = strtoupper($value);
        }

        self::$countriesCache[$type] = $countries;

        return $countries;
    }

    /**
     * Loads country data from JSON file for converting from ISO code to English name
     * Taken from https://github.com/Neriderc/GVExport/blob/c924040d89ff03bac9e7d8c8f28149f48d01708e/app/Utils.php#L125 added cache-like static variable to avoid loading the file multiple times, removed return type anotation because it is not compatible with webtrees 2.0.x (PHP 7.4) and 2.1.x (PHP 8.0)
     *
     * @return array<string>
     */
    public static function loadCountryDataFileToNameArray()
    {
        if (!empty(self::$countriesIsoToName)) {
            return self::$countriesIsoToName;
        }

        $codeToCountry = file_get_contents(dirname(__FILE__) . "/../resources/data/CountryFromCode.json");

        $countries = [];

        $json = json_decode($codeToCountry, true);
        foreach ($json as $code => $country) {
            $countries[strtoupper($code)] = $country;
        }
        self::$countriesIsoToName = $countries;
        return $countries;
    }   

    /**
     * Validates that a format string requires at most the allowed number of sprintf() arguments
     * and contains no unescaped standalone '%' characters that would break sprintf() in PHP 8+.
     *
     * Compatible with PHP 7.4 through PHP 8.6.
     *
     * @param string $format   The source or translated string to validate.
     * @param int    $maxArgs  Maximum allowed arguments (0 for translate without args, 1 for plural with only $count).
     * @return bool            Returns true if the string is valid, false otherwise.
     */
    public static function isValidI18NFormat(string $format, int $maxArgs = 0): bool
    {
        // Strip escaped '%%' sequences so literal percent signs do not interfere
        // with placeholder or unescaped '%' detection.
        $cleaned = str_replace('%%', '', $format);

        // Match any valid sprintf() specifier (including positional and dynamic '*' modifiers).
        $pattern = '/%(?:(?P<pos>\d+)\$)?[+-]?(?:0|\'.)?-?(?P<width>\d+|\*(?:(?P<wpos>\d+)\$)?)?(?:\.(?P<prec>\d+|\*(?:(?P<ppos>\d+)\$)?))?l?[bcdeEfFgGhHosuxX]/s';

        // In PHP 8.0+, sprintf() throws a ValueError if an unescaped '%' is not a valid specifier.
        // Check that every remaining '%' is the start of a valid specifier.
        $withoutValidSpecifiers = preg_replace($pattern, '', $cleaned);
        if ($withoutValidSpecifiers === null || strpos($withoutValidSpecifiers, '%') !== false) {
            return false;
        }

        if (preg_match_all($pattern, $cleaned, $matches, PREG_SET_ORDER) === 0) {
            return true;
        }

        $sequentialIndex = 0;
        $maxReferencedArg = 0;

        foreach ($matches as $match) {
            // Dynamic width '*' consumes an argument
            if (isset($match['width']) && strpos($match['width'], '*') === 0) {
                $argNum = ($match['wpos'] ?? '') !== '' ? (int) $match['wpos'] : ++$sequentialIndex;
                $maxReferencedArg = max($maxReferencedArg, $argNum);
            }

            // Dynamic precision '.*' consumes an argument
            if (isset($match['prec']) && strpos($match['prec'], '*') === 0) {
                $argNum = ($match['ppos'] ?? '') !== '' ? (int) $match['ppos'] : ++$sequentialIndex;
                $maxReferencedArg = max($maxReferencedArg, $argNum);
            }

            // Main specifier consumes an argument (positional '%1$d' or sequential '%d')
            $argNum = ($match['pos'] ?? '') !== '' ? (int) $match['pos'] : ++$sequentialIndex;
            $maxReferencedArg = max($maxReferencedArg, $argNum);
        }

        return $maxReferencedArg <= $maxArgs;
    }

    /**
     * Helper for I18N::plural() when no extra arguments besides $count are passed.
     *
     * @param string $singular Singular source string.
     * @param string $plural   Plural source string.
     * @param int    $count    Item count.
     * @return string
     */
    public static function safePlural(string $singular, string $plural, int $count): string
    {
        if (!self::isValidI18NFormat($singular, 1) || !self::isValidI18NFormat($plural, 1)) {
            throw new \InvalidArgumentException(
                'Singular or plural source string requires more than the $count argument or has unescaped "%".'
            );
        }

        $translated = I18N::plural($singular, $plural, $count, I18N::number($count));

        if (!self::isValidI18NFormat($translated, 1)) {
            throw new \RuntimeException(
                sprintf('Translated plural string "%s" requires unexpected arguments.', $translated)
            );
        }

        return $translated;
    }
    
}
