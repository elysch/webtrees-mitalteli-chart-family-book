<?php

/**
 * Self-tests of the chart layout.
 *
 * Stand-in objects (no database, no real tree) and the catalogue of edge cases that the settings page of the module can run.
 * The chart is drawn by the real templates of the module; only the boxes are replaced by simple test boxes with a known height.
 * The measurements are done in the browser, see resources/views/admin/tests.phtml.
 */

declare(strict_types=1);

namespace Mitalteli\Webtrees\Chart\EnhancedFamilyBookChart;

use Fisharebest\Webtrees\I18N;

/**
 * A person of the test tree. It only has what the templates of the chart ask for.
 */
final class SelfTestIndividual
{
    /** @var string */
    private $name;

    /** @var int */
    private $height;

    /** @var array<int,SelfTestFamily> */
    private $spouse_families = [];

    /** @var array<int,SelfTestFamily> */
    private $child_families = [];

    public function __construct(string $name, int $height = 0)
    {
        $this->name   = $name;
        $this->height = $height;
    }

    public function fullName(): string
    {
        return $this->name;
    }

    public function name(): string
    {
        return $this->name;
    }

    /** Minimum height of the box in pixels (0: the height of its content). */
    public function height(): int
    {
        return $this->height;
    }

    public function addSpouseFamily(SelfTestFamily $family): void
    {
        $this->spouse_families[] = $family;
    }

    public function addChildFamily(SelfTestFamily $family): void
    {
        $this->child_families[] = $family;
    }

    public function spouseFamilies()
    {
        return SelfTestCases::collect($this->spouse_families);
    }

    public function childFamilies()
    {
        return SelfTestCases::collect($this->child_families);
    }
}

/**
 * A family (couple and children) of the test tree.
 */
final class SelfTestFamily
{
    /** @var SelfTestIndividual|null */
    private $husband;

    /** @var SelfTestIndividual|null */
    private $wife;

    /** @var array<int,SelfTestIndividual> */
    private $children;

    /** @var bool */
    private $marriage;

    /** @var bool */
    private $divorce;

    /** @var int */
    private $data_height;

    /**
     * @param array<int,SelfTestIndividual> $children
     */
    public function __construct(?SelfTestIndividual $husband, ?SelfTestIndividual $wife, array $children, bool $marriage, bool $divorce, int $data_height)
    {
        $this->husband     = $husband;
        $this->wife        = $wife;
        $this->children    = $children;
        $this->marriage    = $marriage;
        $this->divorce     = $divorce;
        $this->data_height = $data_height;

        if ($husband !== null) {
            $husband->addSpouseFamily($this);
        }

        if ($wife !== null) {
            $wife->addSpouseFamily($this);
        }

        foreach ($children as $child) {
            $child->addChildFamily($this);
        }
    }

    public function husband(): ?SelfTestIndividual
    {
        return $this->husband;
    }

    public function wife(): ?SelfTestIndividual
    {
        return $this->wife;
    }

    public function spouse($individual): ?SelfTestIndividual
    {
        return $individual === $this->husband ? $this->wife : $this->husband;
    }

    public function children()
    {
        return SelfTestCases::collect($this->children);
    }

    public function hasMarriage(): bool
    {
        return $this->marriage;
    }

    public function hasDivorce(): bool
    {
        return $this->divorce;
    }

    public function dataHeight(): int
    {
        return $this->data_height;
    }

    /**
     * @param array<int,string> $types
     */
    public function facts(array $types)
    {
        $facts = [];

        if (in_array('MARR', $types, true) && $this->marriage) {
            $facts[] = 'MARR';
        }

        if (in_array('DIV', $types, true) && $this->divorce) {
            $facts[] = 'DIV';
        }

        return SelfTestCases::collect($facts);
    }
}

/**
 * The catalogue of edge cases.
 */
final class SelfTestCases
{
    /** Id of every case with its title and description, in the order they are shown. */
    public static function list(): array
    {
        $list = [];

        foreach (self::definitions() as $id => $definition) {
            $list[] = ['id' => $id, 'title' => $definition['title'], 'description' => $definition['description']];
        }

        return $list;
    }

    public static function exists(string $id): bool
    {
        return array_key_exists($id, self::definitions());
    }

    /**
     * The tree of a case.
     *
     * @return array{individual:SelfTestIndividual,options:array<string,mixed>,expect:array<string,mixed>}|null
     */
    public static function build(string $id): ?array
    {
        $definitions = self::definitions();

        if (!array_key_exists($id, $definitions)) {
            return null;
        }

        $case = ($definitions[$id]['build'])();

        $case['options'] = $case['options'] + ['book_size' => 3, 'spouses' => true, 'marriages' => true, 'divorces' => true];
        $case['expect']  = $case['expect'] + ['roots' => self::roots($case['options']['book_size'] - 1)];

        return $case;
    }

    /**
     * A collection of the class that this version of webtrees uses (Illuminate up to 2.2, its own since 2.3).
     *
     * @param array<int,mixed> $items
     *
     * @return object
     */
    public static function collect(array $items)
    {
        $class = class_exists('Illuminate\\Support\\Collection') ? 'Illuminate\\Support\\Collection' : 'Fisharebest\\Collection\\Collection';

        return new $class($items);
    }

    /**
     * Checks of the logic of the settings page (they do not need a browser). Id, title and description of each one.
     *
     * @return array<int,array{id:string,title:string,description:string}>
     */
    public static function settingsList(): array
    {
        $list = [];

        foreach (self::settingsDefinitions() as $id => $definition) {
            $list[] = ['id' => $id, 'title' => $definition['title'], 'description' => $definition['description']];
        }

        return $list;
    }

    public static function settingsExists(string $id): bool
    {
        return array_key_exists($id, self::settingsDefinitions());
    }

    /**
     * Runs one check of the settings.
     *
     * @param object|null $instance The module, for the checks that need to look at webtrees
     *
     * @return array<int,string> The problems found (empty when the check passes)
     */
    public static function settingsCheck(string $id, $instance = null): array
    {
        $definitions = self::settingsDefinitions();

        if (!array_key_exists($id, $definitions)) {
            return ['unknown check'];
        }

        try {
            return ($definitions[$id]['check'])($instance);
        } catch (\Throwable $exception) {
            return ['exception: ' . $exception->getMessage()];
        }
    }

    /**
     * @param array<string,mixed> $expected
     * @param array<string,mixed> $found
     *
     * @return array<int,string>
     */
    private static function differences(array $expected, array $found, string $context = ''): array
    {
        $problems = [];

        foreach ($expected as $name => $value) {
            if (!array_key_exists($name, $found) || $found[$name] !== $value) {
                $problems[] = $context . $name . ': expected ' . var_export($value, true) . ' and found ' . var_export($found[$name] ?? null, true);
            }
        }

        return $problems;
    }

    /**
     * @return array<string,array{title:string,description:string,check:callable}>
     */
    private static function settingsDefinitions(): array
    {
        $module = EnhancedFamilyBookChartModule::class;

        return [
            'settings-core-status' => [
                'title'       => I18N::translate('Settings: disabling the webtrees "Family book" chart'),
                'description' => I18N::translate('The option writes the same status as the check box of the modules list: "disabled" when it is ticked and "enabled" when it is not.'),
                'check'       => static function () use ($module): array {
                    return self::differences(
                        ['disabled' => 'disabled', 'enabled' => 'enabled'],
                        ['disabled' => $module::coreFamilyBookStatus(false), 'enabled' => $module::coreFamilyBookStatus(true)]
                    );
                },
            ],
            'settings-core-found' => [
                'title'       => I18N::translate('Settings: the webtrees "Family book" chart can be found'),
                'description' => I18N::translate('The option needs the module of webtrees named family_book_chart. Here its state is only read, never changed.'),
                'check'       => static function ($instance = null): array {
                    if (!is_object($instance) || !method_exists($instance, 'coreFamilyBookState')) {
                        return ['the module is not available to this check'];
                    }

                    return $instance->coreFamilyBookState()['found'] ? [] : ['the module "family_book_chart" of webtrees was not found: the option of the settings page cannot change it'];
                },
            ],
            'settings-defaults' => [
                'title'       => I18N::translate('Settings: values when nothing has been saved'),
                'description' => I18N::translate('The debug level is hidden and the options of the chart have their usual values.'),
                'check'       => static function () use ($module): array {
                    return self::differences([
                        'show_debug_level'      => false,
                        'book_size'             => 3,
                        'generations'           => 8,
                        'places_format'         => 0,
                        'spouses'               => true,
                        'marriages'             => true,
                        'divorces'              => true,
                        'extra_images'          => true,
                        'debug'                 => 0,
                    ], $module::normalizeSettings([]));
                },
            ],
            'settings-valid' => [
                'title'       => I18N::translate('Settings: valid values are kept'),
                'description' => I18N::translate('Every allowed value of every option is accepted, including the limits of the ranges.'),
                'check'       => static function () use ($module): array {
                    $problems = [];

                    foreach ([2, 3, 4, 5] as $value) {
                        $problems = array_merge($problems, self::differences(['book_size' => $value], $module::normalizeSettings(['book_size' => (string) $value])));
                    }

                    foreach ([2, 6, 10] as $value) {
                        $problems = array_merge($problems, self::differences(['generations' => $value], $module::normalizeSettings(['generations' => (string) $value])));
                    }

                    foreach ([0, 5, 10, 20, 30, 40] as $value) {
                        $problems = array_merge($problems, self::differences(['places_format' => $value], $module::normalizeSettings(['places_format' => (string) $value])));
                    }

                    $problems = array_merge($problems, self::differences(['debug' => 1], $module::normalizeSettings(['debug' => '1'])));
                    $problems = array_merge($problems, self::differences([
                        'show_debug_level'      => true,
                        'spouses'               => false,
                        'marriages'             => false,
                        'divorces'              => false,
                        'extra_images'          => false,
                    ], $module::normalizeSettings([
                        'show_debug_level'      => '1',
                        'spouses'               => '0',
                        'marriages'             => '0',
                        'divorces'              => '0',
                        'extra_images'          => '0',
                    ])));

                    return $problems;
                },
            ],
            'settings-invalid' => [
                'title'       => I18N::translate('Settings: invalid values are replaced by their default'),
                'description' => I18N::translate('Out of range, not a number, negative, decimal or empty values never reach the chart.'),
                'check'       => static function () use ($module): array {
                    $problems = [];

                    foreach (['1', '6', '99', '-2', '3.5', 'abc', '', '３', '1e1', ' 3', '0x3'] as $value) {
                        $problems = array_merge($problems, self::differences(['book_size' => 3], $module::normalizeSettings(['book_size' => $value]), 'book_size "' . $value . '": '));
                    }

                    foreach (['1', '11', '0', '-1', 'x', ''] as $value) {
                        $problems = array_merge($problems, self::differences(['generations' => 8], $module::normalizeSettings(['generations' => $value]), 'generations "' . $value . '": '));
                    }

                    foreach (['1', '7', '50', '-5', 'x', ''] as $value) {
                        $problems = array_merge($problems, self::differences(['places_format' => 0], $module::normalizeSettings(['places_format' => $value]), 'places_format "' . $value . '": '));
                    }

                    foreach (['2', '9', '-1', 'x', ''] as $value) {
                        $problems = array_merge($problems, self::differences(['debug' => 0], $module::normalizeSettings(['debug' => $value]), 'debug "' . $value . '": '));
                    }

                    // Not a list of values: the setting is ignored.
                    $problems = array_merge($problems, self::differences(['book_size' => 3], $module::normalizeSettings(['book_size' => ['4']])));

                    return $problems;
                },
            ],
            'settings-roundtrip' => [
                'title'       => I18N::translate('Settings: what is saved is read back unchanged'),
                'description' => I18N::translate('The values are stored as text: reading them again gives exactly the same settings.'),
                'check'       => static function () use ($module): array {
                    $original = $module::normalizeSettings([
                        'show_debug_level'      => '1',
                        'book_size'             => '5',
                        'generations'           => '4',
                        'places_format'         => '10',
                        'spouses'               => '1',
                        'marriages'             => '0',
                        'divorces'              => '1',
                        'extra_images'          => '0',
                        'debug'                 => '1',
                    ]);
                    $stored   = [];

                    foreach ($original as $name => $value) {
                        $stored[$name] = is_bool($value) ? ($value ? '1' : '0') : (string) $value;
                    }

                    return self::differences($original, $module::normalizeSettings($stored));
                },
            ],
            'i18n-format-validation' => [
                'title'       => I18N::translate('I18N and PLAC format handling'),
                'description' => I18N::translate('Valid sprintf formats, unsafe PLAC values, and plural strings are handled safely.'),
                'check'       => static function () use ($module): array {
                    $problems = [];
                    $formats  = [
                        ['plain text', 0, true],
                        ['100%% complete', 0, true],
                        ['%s', 1, true],
                        ['%1$s %2$d', 2, true],
                        ['%*.*f', 3, true],
                        ['%1$*2$.*3$f', 3, true],
                        ['%s', 0, false],
                        ['%2$s', 1, false],
                        ['100%', 0, false],
                        ['%q', 1, false],
                        ['trailing %', 0, false],
                    ];

                    foreach ($formats as [$format, $maxArgs, $expected]) {
                        $actual = Util::isValidI18NFormat($format, $maxArgs);
                        if ($actual !== $expected) {
                            $problems[] = 'isValidI18NFormat(' . var_export($format, true) . ', ' . $maxArgs . '): expected ' . var_export($expected, true) . ', found ' . var_export($actual, true);
                        }
                    }

                    foreach ([
                        'Testville, Some State, 100%'   => 'Testville, 100%',
                        'Testville, Some State, %s'     => 'Testville, %s',
                        'Testville, Some State, %2$s'   => 'Testville, %2$s',
                        'Testville, Some State, %q'     => 'Testville, %q',
                        'Testville, Some State, 100%%' => 'Testville, 100%',
                    ] as $place => $expected) {
                        $problems = array_merge($problems, self::placeProblems($place, [
                            $module::OPTION_CITY_AND_COUNTRY => $expected,
                        ]));
                    }

                    foreach ([1, 2] as $count) {
                        $expected = I18N::plural('%s place', '%s places', $count, I18N::number($count));
                        $actual   = Util::safePlural('%s place', '%s places', $count);
                        $problems = array_merge($problems, self::differences(
                            ['plural' => $expected],
                            ['plural' => $actual],
                            'safePlural count ' . $count . ': '
                        ));
                    }

                    foreach ([['%2$s place', '%s places'], ['%d place', '100% places']] as [$singular, $plural]) {
                        try {
                            Util::safePlural($singular, $plural, 1);
                            $problems[] = 'safePlural accepted invalid formats: ' . var_export([$singular, $plural], true);
                        } catch (\InvalidArgumentException $exception) {
                            // Expected: plural strings must only consume the count argument.
                        }
                    }

                    return $problems;
                },
            ],
            'places-full-name' => [
                'title'       => I18N::translate('Places: country written with its full name'),
                'description' => I18N::translate('The country is shown correctly as full name, 2 letter code and 3 letter code.'),
                'check'       => static function (): array {
                    return self::countryProblems('Mexico', 'Mexico');
                },
            ],
            'places-iso2' => [
                'title'       => I18N::translate('Places: country written as a 2 letter code'),
                'description' => I18N::translate('The country is shown correctly as full name, 2 letter code and 3 letter code.'),
                'check'       => static function (): array {
                    return self::countryProblems('MX', 'Mexico');
                },
            ],
            'places-iso3' => [
                'title'       => I18N::translate('Places: country written as a 3 letter code'),
                'description' => I18N::translate('The country is shown correctly as full name, 2 letter code and 3 letter code.'),
                'check'       => static function (): array {
                    return self::countryProblems('MEX', 'Mexico');
                },
            ],
            'places-unknown' => [
                'title'       => I18N::translate('Places: a country that is not recognised'),
                'description' => I18N::translate('A country that is not in the lists is shown exactly as it was received.'),
                'check'       => static function () use ($module): array {
                    $problems = [];

                    // "%" and escaped HTML must not break or change anything.
                    foreach (['Narnia', 'Illinois', 'XX', 'XXX', '100% %s', '&lt;script&gt;alert(1)&lt;/script&gt;'] as $country) {
                        $place    = 'Testville, ' . $country;
                        $expected = [$module::OPTION_CITY_AND_COUNTRY => $place, $module::OPTION_2_LETTER_ISO => $place, $module::OPTION_3_LETTER_ISO => $place];
                        $problems = array_merge($problems, self::placeProblems('Testville, Some State, ' . $country, $expected));
                    }

                    return $problems;
                },
            ],
            'places-unchanged' => [
                'title'       => I18N::translate('Places: full place and city only'),
                'description' => I18N::translate('The full place is never changed and the city only option shows the first part.'),
                'check'       => static function () use ($module): array {
                    $problems = [];

                    foreach (['Mexico', 'MX', 'MEX', 'Narnia'] as $country) {
                        $place    = 'Testville, Some State, ' . $country;
                        $problems = array_merge($problems, self::placeProblems($place, [$module::OPTION_UNCHANGED_PLACE_NAME => $place, $module::OPTION_CITY_ONLY => 'Testville']));
                    }

                    return $problems;
                },
            ],
            'places-variants' => [
                'title'       => I18N::translate('Places: unusual ways of writing a place'),
                'description' => I18N::translate('Spaces, capital letters, accents, a country alone and HTML from webtrees are handled.'),
                'check'       => static function () use ($module): array {
                    $mexico = I18N::translate('Mexico');
                    $cases  = [
                        '  Testville ,  Some State ,  mx  ' => ['Testville, ' . $mexico, 'Testville, MX', 'Testville, MEX', '  Testville ,  Some State , ' . $mexico],
                        'Testville, Some State, mex'        => ['Testville, ' . $mexico, 'Testville, MX', 'Testville, MEX', 'Testville, Some State, ' . $mexico],
                        'MX'                                => [$mexico, 'MX', 'MEX', $mexico],
                        'MEX'                               => [$mexico, 'MX', 'MEX', $mexico],
                        '<bdi>Testville, MEX</bdi>'         => ['<bdi>Testville, ' . $mexico . '</bdi>', '<bdi>Testville, MX</bdi>', '<bdi>Testville, MEX</bdi>', '<bdi>Testville, ' . $mexico . '</bdi>'],
                        'Narnia'                            => ['Narnia', 'Narnia', 'Narnia', 'Narnia'],
                    ];
                    $problems = [];

                    foreach ($cases as $place => $expected) {
                        $problems = array_merge($problems, self::placeProblems($place, [
                            $module::OPTION_CITY_AND_COUNTRY => $expected[0],
                            $module::OPTION_2_LETTER_ISO     => $expected[1],
                            $module::OPTION_3_LETTER_ISO     => $expected[2],
                            $module::OPTION_FULL_PLACE_NAME  => $expected[3],
                        ]));
                    }

                    // Capital letters with accents, and an apostrophe escaped by webtrees.
                    foreach (['MÉXICO' => 'MX', 'Côte d&#039;Ivoire' => 'CI'] as $country => $code) {
                        $problems = array_merge($problems, self::placeProblems('Testville, ' . $country, [$module::OPTION_2_LETTER_ISO => 'Testville, ' . $code]));
                    }

                    return $problems;
                },
            ],
        ];
    }

    /**
     * Formats one place with every given option.
     *
     * @param array<int,string> $expected Option => expected text
     *
     * @return array<int,string>
     */
    private static function placeProblems(string $place, array $expected): array
    {
        $found = [];

        foreach (array_keys($expected) as $option) {
            $found[$option] = Util::getAbbreviatedPlace($place, $option);
        }

        return self::differences($expected, $found, '"' . $place . '", option ');
    }

    /**
     * One country, however it is written in the place, in the three country formats.
     *
     * @return array<int,string>
     */
    private static function countryProblems(string $written, string $name): array
    {
        $module = EnhancedFamilyBookChartModule::class;
        // A full name is translated as written; a code is first converted to the English name.
        $full = I18N::translate($name);

        return self::placeProblems('Testville, Some State, ' . $written, [
            $module::OPTION_FULL_PLACE_NAME => 'Testville, Some State, ' . $full,
            $module::OPTION_CITY_AND_COUNTRY => 'Testville, ' . $full,
            $module::OPTION_2_LETTER_ISO     => 'Testville, MX',
            $module::OPTION_3_LETTER_ISO     => 'Testville, MEX',
        ]);
    }

    /** Number of blocks of ancestors that the chart draws for that many generations (the missing ones are drawn empty). */
    private static function roots(int $generations): int
    {
        return $generations <= 1 ? 1 : 1 + 2 * self::roots($generations - 1);
    }

    private static function person(string $name, int $height = 0): SelfTestIndividual
    {
        return new SelfTestIndividual($name, $height);
    }

    /**
     * @param array<int,SelfTestIndividual> $children
     */
    private static function family(?SelfTestIndividual $husband, ?SelfTestIndividual $wife, array $children = [], bool $marriage = true, bool $divorce = false, int $data_height = 0): SelfTestFamily
    {
        return new SelfTestFamily($husband, $wife, $children, $marriage, $divorce, $data_height);
    }

    /**
     * @return array<int,SelfTestIndividual>
     */
    private static function kids(string $prefix, int $count): array
    {
        $kids = [];

        for ($i = 1; $i <= $count; $i++) {
            $kids[] = self::person($prefix . ' ' . $i);
        }

        return $kids;
    }

    /**
     * Gives a person known parents, and so on up the given number of couple generations.
     *
     * @param int      $levels        Couple generations above the person (1: only the parents)
     * @param int|null $mother_levels Couple generations above the mother (null: one less than the father's)
     */
    private static function ancestors(SelfTestIndividual $child, int $levels, bool $marriage = true, ?int $mother_levels = null, string $path = '', bool $with_mother = true): void
    {
        $father = self::person('Father' . ($path === '' ? '' : ' ' . $path));
        $mother = $with_mother ? self::person('Mother' . ($path === '' ? '' : ' ' . $path)) : null;

        self::family($father, $mother, [$child], $marriage);

        if ($levels > 1) {
            self::ancestors($father, $levels - 1, $marriage, null, $path . 'F');

            if ($mother !== null) {
                $up = $mother_levels ?? ($levels - 1);

                if ($up > 0) {
                    self::ancestors($mother, $up, $marriage, null, $path . 'M');
                }
            }
        }
    }

    /**
     * @return array<string,array{title:string,description:string,build:callable}>
     */
    private static function definitions(): array
    {
        return [
            'no-families' => [
                'title'       => I18N::translate('Person without partners'),
                'description' => I18N::translate('The person is drawn alone and the line goes straight to the parents.'),
                'build'       => static function (): array {
                    $me = self::person('Main person');
                    self::ancestors($me, 2);

                    return ['individual' => $me, 'options' => [], 'expect' => ['couples' => 0]];
                },
            ],
            'spouses-hidden' => [
                'title'       => I18N::translate('Spouses hidden'),
                'description' => I18N::translate('With the option "Spouses" off the person is drawn once, with all the children together.'),
                'build'       => static function (): array {
                    $me = self::person('Main person');
                    self::family($me, self::person('First partner'), self::kids('Child A', 2));
                    self::family($me, self::person('Second partner'), self::kids('Child B', 2));
                    self::ancestors($me, 2);

                    return ['individual' => $me, 'options' => ['spouses' => false], 'expect' => ['couples' => 0]];
                },
            ],
            'one-marriage' => [
                'title'       => I18N::translate('One marriage'),
                'description' => I18N::translate('One couple with its children, and parents and grandparents.'),
                'build'       => static function (): array {
                    $me = self::person('Main person');
                    self::family($me, self::person('Partner'), self::kids('Child', 2));
                    self::ancestors($me, 2);

                    return ['individual' => $me, 'options' => [], 'expect' => ['couples' => 1, 'children' => [2]]];
                },
            ],
            'one-marriage-no-data' => [
                'title'       => I18N::translate('One marriage without marriage data'),
                'description' => I18N::translate('The couple has no marriage fact: the two people are drawn together and the line still meets the bracket.'),
                'build'       => static function (): array {
                    $me = self::person('Main person');
                    self::family($me, self::person('Partner'), self::kids('Child', 2), false);
                    self::ancestors($me, 2, false);

                    return ['individual' => $me, 'options' => [], 'expect' => ['couples' => 1, 'children' => [2]]];
                },
            ],
            'one-marriage-divorced' => [
                'title'       => I18N::translate('One marriage with divorce'),
                'description' => I18N::translate('Marriage and divorce data between the two people of the couple.'),
                'build'       => static function (): array {
                    $me = self::person('Main person');
                    self::family($me, self::person('Partner'), self::kids('Child', 1), true, true);
                    self::ancestors($me, 2);

                    return ['individual' => $me, 'options' => [], 'expect' => ['couples' => 1, 'children' => [1]]];
                },
            ],
            'one-marriage-unknown-spouse' => [
                'title'       => I18N::translate('Family with an unknown spouse'),
                'description' => I18N::translate('The family has children but the other parent is not known: an empty box is drawn.'),
                'build'       => static function (): array {
                    $me = self::person('Main person');
                    self::family($me, null, self::kids('Child', 2), false);
                    self::ancestors($me, 2);

                    return ['individual' => $me, 'options' => [], 'expect' => ['couples' => 1, 'children' => [2]]];
                },
            ],
            'one-marriage-childless' => [
                'title'       => I18N::translate('One marriage without children'),
                'description' => I18N::translate('Nothing is drawn on the left of the couple.'),
                'build'       => static function (): array {
                    $me = self::person('Main person');
                    self::family($me, self::person('Partner'), []);
                    self::ancestors($me, 2);

                    return ['individual' => $me, 'options' => [], 'expect' => ['couples' => 1, 'children' => [0]]];
                },
            ],
            'one-marriage-many-children' => [
                'title'       => I18N::translate('One marriage with many children'),
                'description' => I18N::translate('The children are taller than the couple: there must be no gap inside the couple.'),
                'build'       => static function (): array {
                    $me = self::person('Main person');
                    self::family($me, self::person('Partner'), self::kids('Child', 9));
                    self::ancestors($me, 1);

                    return ['individual' => $me, 'options' => [], 'expect' => ['couples' => 1, 'children' => [9]]];
                },
            ],
            'one-marriage-tall-ancestors' => [
                'title'       => I18N::translate('One marriage and four generations of ancestors'),
                'description' => I18N::translate('The ancestors are much taller than the couple: the lines are extended and the couple stays together.'),
                'build'       => static function (): array {
                    $me = self::person('Main person');
                    self::family($me, self::person('Partner'), self::kids('Child', 2));
                    self::ancestors($me, 4);

                    return ['individual' => $me, 'options' => ['book_size' => 5], 'expect' => ['couples' => 1, 'children' => [2]]];
                },
            ],
            'ancestors-asymmetric' => [
                'title'       => I18N::translate('Deep paternal side, no maternal side'),
                'description' => I18N::translate('Only the father has known ancestors: the parents stay centred and both lines meet their brackets.'),
                'build'       => static function (): array {
                    $me = self::person('Main person');
                    self::family($me, self::person('Partner'), self::kids('Child', 2));
                    self::ancestors($me, 4, true, 0);

                    return ['individual' => $me, 'options' => ['book_size' => 5], 'expect' => ['couples' => 1, 'children' => [2]]];
                },
            ],
            'ancestors-no-marriage-data' => [
                'title'       => I18N::translate('Ancestors without marriage data'),
                'description' => I18N::translate('No ancestor couple has a marriage fact: each couple is still together and connected.'),
                'build'       => static function (): array {
                    $me = self::person('Main person');
                    self::family($me, self::person('Partner'), self::kids('Child', 2), false);
                    self::ancestors($me, 3, false);

                    return ['individual' => $me, 'options' => ['book_size' => 4], 'expect' => ['couples' => 1, 'children' => [2]]];
                },
            ],
            'ancestors-one-parent' => [
                'title'       => I18N::translate('Only one parent known'),
                'description' => I18N::translate('The mother is not known: an empty box is drawn in her place.'),
                'build'       => static function (): array {
                    $me = self::person('Main person');
                    self::family($me, self::person('Partner'), self::kids('Child', 2));
                    self::ancestors($me, 3, true, null, '', false);

                    return ['individual' => $me, 'options' => ['book_size' => 4], 'expect' => ['couples' => 1, 'children' => [2]]];
                },
            ],
            'ancestors-unequal-heights' => [
                'title'       => I18N::translate('Boxes of different heights'),
                'description' => I18N::translate('People with very different box heights (photos, long places): the couples are still together and centred.'),
                'build'       => static function (): array {
                    $me      = self::person('Main person', 150);
                    $partner = self::person('Partner', 48);
                    self::family($me, $partner, [self::person('Child 1', 120), self::person('Child 2', 50)], true, false, 60);
                    $father = self::person('Father', 140);
                    $mother = self::person('Mother', 52);
                    self::family($father, $mother, [$me], true, false, 90);
                    $grand_father = self::person('Grandfather', 110);
                    $grand_mother = self::person('Grandmother', 60);
                    self::family($grand_father, $grand_mother, [$father], true, false, 70);

                    return ['individual' => $me, 'options' => [], 'expect' => ['couples' => 1, 'children' => [2], 'tolerance' => 40]];
                },
            ],
            'two-marriages' => [
                'title'       => I18N::translate('Two marriages with children'),
                'description' => I18N::translate('The reported case: the children of each marriage are next to their own couple.'),
                'build'       => static function (): array {
                    $me = self::person('Main person');
                    self::family($me, self::person('First partner'), self::kids('Child A', 2));
                    self::family($me, self::person('Second partner'), self::kids('Child B', 2));
                    self::ancestors($me, 2);

                    return ['individual' => $me, 'options' => [], 'expect' => ['couples' => 2, 'children' => [2, 2]]];
                },
            ],
            'two-marriages-first-childless' => [
                'title'       => I18N::translate('Two marriages, the first without children'),
                'description' => I18N::translate('Only the second couple has children.'),
                'build'       => static function (): array {
                    $me = self::person('Main person');
                    self::family($me, self::person('First partner'), []);
                    self::family($me, self::person('Second partner'), self::kids('Child B', 3));
                    self::ancestors($me, 2);

                    return ['individual' => $me, 'options' => [], 'expect' => ['couples' => 2, 'children' => [0, 3]]];
                },
            ],
            'two-marriages-many-children' => [
                'title'       => I18N::translate('Two marriages, the second with many children'),
                'description' => I18N::translate('Rows of different height: the couples keep their people together and the line joins both of them.'),
                'build'       => static function (): array {
                    $me = self::person('Main person');
                    self::family($me, self::person('First partner'), self::kids('Child A', 1));
                    self::family($me, self::person('Second partner'), self::kids('Child B', 7));
                    self::ancestors($me, 2);

                    return ['individual' => $me, 'options' => [], 'expect' => ['couples' => 2, 'children' => [1, 7]]];
                },
            ],
            'three-marriages' => [
                'title'       => I18N::translate('Three marriages'),
                'description' => I18N::translate('First, middle and last couple, with 1, 0 and 2 children.'),
                'build'       => static function (): array {
                    $me = self::person('Main person');
                    self::family($me, self::person('First partner'), self::kids('Child A', 1));
                    self::family($me, self::person('Second partner'), [], true, true);
                    self::family($me, self::person('Third partner'), self::kids('Child C', 2));
                    self::ancestors($me, 2);

                    return ['individual' => $me, 'options' => [], 'expect' => ['couples' => 3, 'children' => [1, 0, 2]]];
                },
            ],
            'marriages-no-data' => [
                'title'       => I18N::translate('Two marriages without marriage data'),
                'description' => I18N::translate('The people of each couple are together even without a marriage box between them.'),
                'build'       => static function (): array {
                    $me = self::person('Main person');
                    self::family($me, self::person('First partner'), self::kids('Child A', 2), false);
                    self::family($me, self::person('Second partner'), self::kids('Child B', 2), false);
                    self::ancestors($me, 2, false);

                    return ['individual' => $me, 'options' => [], 'expect' => ['couples' => 2, 'children' => [2, 2]]];
                },
            ],
            'two-marriages-tall-ancestors' => [
                'title'       => I18N::translate('Two marriages and four generations of ancestors'),
                'description' => I18N::translate('Everything together: several couples on the left and a tall tree of ancestors on the right.'),
                'build'       => static function (): array {
                    $me = self::person('Main person');
                    self::family($me, self::person('First partner'), self::kids('Child A', 2));
                    self::family($me, self::person('Second partner'), self::kids('Child B', 2));
                    self::ancestors($me, 4);

                    return ['individual' => $me, 'options' => ['book_size' => 5], 'expect' => ['couples' => 2, 'children' => [2, 2]]];
                },
            ],
            'no-parents' => [
                'title'       => I18N::translate('No parents known'),
                'description' => I18N::translate('The person has no parents: empty boxes are drawn and still connected.'),
                'build'       => static function (): array {
                    $me = self::person('Main person');
                    self::family($me, self::person('Partner'), self::kids('Child', 2));

                    return ['individual' => $me, 'options' => [], 'expect' => ['couples' => 1, 'children' => [2]]];
                },
            ],
            'one-generation' => [
                'title'       => I18N::translate('Only one generation'),
                'description' => I18N::translate('The book shows one generation: the parents are drawn but not their ancestors.'),
                'build'       => static function (): array {
                    $me = self::person('Main person');
                    self::family($me, self::person('Partner'), self::kids('Child', 2));
                    self::ancestors($me, 2);

                    return ['individual' => $me, 'options' => ['book_size' => 1], 'expect' => ['couples' => 1, 'children' => [2]]];
                },
            ],
            'grandchildren' => [
                'title'       => I18N::translate('Children with their own children'),
                'description' => I18N::translate('Several generations of descendants on the left: no box overlaps another one.'),
                'build'       => static function (): array {
                    $me   = self::person('Main person');
                    $kids = self::kids('Child', 3);
                    self::family($me, self::person('Partner'), $kids);
                    self::family($kids[0], self::person('Child 1 partner'), self::kids('Grandchild', 2));
                    self::family($kids[2], self::person('Child 3 partner'), self::kids('Grandchild C', 3));
                    self::ancestors($me, 2);

                    return ['individual' => $me, 'options' => [], 'expect' => ['couples' => 1, 'children' => [8]]];
                },
            ],
        ];
    }
}
