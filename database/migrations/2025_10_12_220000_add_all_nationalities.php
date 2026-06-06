<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Skip for SQLite (testing environment) - nationalities table not created on SQLite
        if (\Illuminate\Support\Facades\Schema::getConnection()->getDriverName() === 'sqlite') {
            return;
        }

        // Add all remaining countries (alphabetically by code)
        // We already have the most common ones, now adding all others
        $nationalities = [
            // A
            ['code' => 'AD', 'name_en' => 'Andorran', 'name_de' => 'Andorranisch', 'sort_order' => 1000],
            ['code' => 'AE', 'name_en' => 'Emirati', 'name_de' => 'Emiratisch', 'sort_order' => 1010],
            ['code' => 'AF', 'name_en' => 'Afghan', 'name_de' => 'Afghanisch', 'sort_order' => 1020],
            ['code' => 'AG', 'name_en' => 'Antiguan', 'name_de' => 'Antiguanisch', 'sort_order' => 1030],
            ['code' => 'AI', 'name_en' => 'Anguillan', 'name_de' => 'Anguillisch', 'sort_order' => 1040],
            ['code' => 'AL', 'name_en' => 'Albanian', 'name_de' => 'Albanisch', 'sort_order' => 1050],
            ['code' => 'AM', 'name_en' => 'Armenian', 'name_de' => 'Armenisch', 'sort_order' => 1060],
            ['code' => 'AO', 'name_en' => 'Angolan', 'name_de' => 'Angolanisch', 'sort_order' => 1070],
            ['code' => 'AQ', 'name_en' => 'Antarctic', 'name_de' => 'Antarktisch', 'sort_order' => 1080],
            ['code' => 'AR', 'name_en' => 'Argentine', 'name_de' => 'Argentinisch', 'sort_order' => 1090],
            ['code' => 'AS', 'name_en' => 'American Samoan', 'name_de' => 'Amerikanisch-Samoanisch', 'sort_order' => 1100],
            ['code' => 'AW', 'name_en' => 'Aruban', 'name_de' => 'Arubanisch', 'sort_order' => 1110],
            ['code' => 'AX', 'name_en' => 'Ålandic', 'name_de' => 'Åländisch', 'sort_order' => 1120],
            ['code' => 'AZ', 'name_en' => 'Azerbaijani', 'name_de' => 'Aserbaidschanisch', 'sort_order' => 1130],

            // B
            ['code' => 'BA', 'name_en' => 'Bosnian', 'name_de' => 'Bosnisch', 'sort_order' => 1140],
            ['code' => 'BB', 'name_en' => 'Barbadian', 'name_de' => 'Barbadisch', 'sort_order' => 1150],
            ['code' => 'BD', 'name_en' => 'Bangladeshi', 'name_de' => 'Bangladeschisch', 'sort_order' => 1160],
            ['code' => 'BF', 'name_en' => 'Burkinabe', 'name_de' => 'Burkinisch', 'sort_order' => 1170],
            ['code' => 'BH', 'name_en' => 'Bahraini', 'name_de' => 'Bahrainisch', 'sort_order' => 1180],
            ['code' => 'BI', 'name_en' => 'Burundian', 'name_de' => 'Burundisch', 'sort_order' => 1190],
            ['code' => 'BJ', 'name_en' => 'Beninese', 'name_de' => 'Beninisch', 'sort_order' => 1200],
            ['code' => 'BL', 'name_en' => 'Saint Barthélemy', 'name_de' => 'Saint-Barthélemy', 'sort_order' => 1210],
            ['code' => 'BM', 'name_en' => 'Bermudian', 'name_de' => 'Bermudisch', 'sort_order' => 1220],
            ['code' => 'BN', 'name_en' => 'Bruneian', 'name_de' => 'Bruneiisch', 'sort_order' => 1230],
            ['code' => 'BO', 'name_en' => 'Bolivian', 'name_de' => 'Bolivianisch', 'sort_order' => 1240],
            ['code' => 'BQ', 'name_en' => 'Caribbean Dutch', 'name_de' => 'Karibisch-Niederländisch', 'sort_order' => 1250],
            ['code' => 'BS', 'name_en' => 'Bahamian', 'name_de' => 'Bahamaisch', 'sort_order' => 1260],
            ['code' => 'BT', 'name_en' => 'Bhutanese', 'name_de' => 'Bhutanisch', 'sort_order' => 1270],
            ['code' => 'BV', 'name_en' => 'Bouvet Island', 'name_de' => 'Bouvetinsel', 'sort_order' => 1280],
            ['code' => 'BW', 'name_en' => 'Botswanan', 'name_de' => 'Botsuanisch', 'sort_order' => 1290],
            ['code' => 'BY', 'name_en' => 'Belarusian', 'name_de' => 'Belarussisch', 'sort_order' => 1300],
            ['code' => 'BZ', 'name_en' => 'Belizean', 'name_de' => 'Belizisch', 'sort_order' => 1310],

            // C
            ['code' => 'CC', 'name_en' => 'Cocos Islander', 'name_de' => 'Kokosinseln', 'sort_order' => 1320],
            ['code' => 'CD', 'name_en' => 'Congolese (DRC)', 'name_de' => 'Kongolesisch (DR Kongo)', 'sort_order' => 1330],
            ['code' => 'CF', 'name_en' => 'Central African', 'name_de' => 'Zentralafrikanisch', 'sort_order' => 1340],
            ['code' => 'CG', 'name_en' => 'Congolese (Republic)', 'name_de' => 'Kongolesisch (Republik)', 'sort_order' => 1350],
            ['code' => 'CI', 'name_en' => 'Ivorian', 'name_de' => 'Ivorisch', 'sort_order' => 1360],
            ['code' => 'CK', 'name_en' => 'Cook Islander', 'name_de' => 'Cookinseln', 'sort_order' => 1370],
            ['code' => 'CL', 'name_en' => 'Chilean', 'name_de' => 'Chilenisch', 'sort_order' => 1380],
            ['code' => 'CM', 'name_en' => 'Cameroonian', 'name_de' => 'Kamerunisch', 'sort_order' => 1390],
            ['code' => 'CO', 'name_en' => 'Colombian', 'name_de' => 'Kolumbianisch', 'sort_order' => 1400],
            ['code' => 'CR', 'name_en' => 'Costa Rican', 'name_de' => 'Costa-Ricanisch', 'sort_order' => 1410],
            ['code' => 'CU', 'name_en' => 'Cuban', 'name_de' => 'Kubanisch', 'sort_order' => 1420],
            ['code' => 'CV', 'name_en' => 'Cape Verdean', 'name_de' => 'Kap-Verdisch', 'sort_order' => 1430],
            ['code' => 'CW', 'name_en' => 'Curaçaoan', 'name_de' => 'Curaçaoisch', 'sort_order' => 1440],
            ['code' => 'CX', 'name_en' => 'Christmas Islander', 'name_de' => 'Weihnachtsinsel', 'sort_order' => 1450],
            ['code' => 'CY', 'name_en' => 'Cypriot', 'name_de' => 'Zyprisch', 'sort_order' => 1460],

            // D
            ['code' => 'DJ', 'name_en' => 'Djiboutian', 'name_de' => 'Dschibutisch', 'sort_order' => 1470],
            ['code' => 'DM', 'name_en' => 'Dominican (Dominica)', 'name_de' => 'Dominicanisch (Dominica)', 'sort_order' => 1480],
            ['code' => 'DO', 'name_en' => 'Dominican (Rep.)', 'name_de' => 'Dominikanisch', 'sort_order' => 1490],
            ['code' => 'DZ', 'name_en' => 'Algerian', 'name_de' => 'Algerisch', 'sort_order' => 1500],

            // E
            ['code' => 'EC', 'name_en' => 'Ecuadorian', 'name_de' => 'Ecuadorianisch', 'sort_order' => 1510],
            ['code' => 'EE', 'name_en' => 'Estonian', 'name_de' => 'Estnisch', 'sort_order' => 1520],
            ['code' => 'EH', 'name_en' => 'Sahrawi', 'name_de' => 'Saharauisch', 'sort_order' => 1530],
            ['code' => 'ER', 'name_en' => 'Eritrean', 'name_de' => 'Eritreisch', 'sort_order' => 1540],
            ['code' => 'ET', 'name_en' => 'Ethiopian', 'name_de' => 'Äthiopisch', 'sort_order' => 1550],

            // F
            ['code' => 'FI', 'name_en' => 'Finnish', 'name_de' => 'Finnisch', 'sort_order' => 1560],
            ['code' => 'FJ', 'name_en' => 'Fijian', 'name_de' => 'Fidschianisch', 'sort_order' => 1570],
            ['code' => 'FK', 'name_en' => 'Falkland Islander', 'name_de' => 'Falklandinseln', 'sort_order' => 1580],
            ['code' => 'FM', 'name_en' => 'Micronesian', 'name_de' => 'Mikronesisch', 'sort_order' => 1590],
            ['code' => 'FO', 'name_en' => 'Faroese', 'name_de' => 'Färöisch', 'sort_order' => 1600],

            // G
            ['code' => 'GA', 'name_en' => 'Gabonese', 'name_de' => 'Gabunisch', 'sort_order' => 1610],
            ['code' => 'GD', 'name_en' => 'Grenadian', 'name_de' => 'Grenadisch', 'sort_order' => 1620],
            ['code' => 'GE', 'name_en' => 'Georgian', 'name_de' => 'Georgisch', 'sort_order' => 1630],
            ['code' => 'GF', 'name_en' => 'French Guianese', 'name_de' => 'Französisch-Guayanisch', 'sort_order' => 1640],
            ['code' => 'GG', 'name_en' => 'Guernsey', 'name_de' => 'Guernsey', 'sort_order' => 1650],
            ['code' => 'GH', 'name_en' => 'Ghanaian', 'name_de' => 'Ghanaisch', 'sort_order' => 1660],
            ['code' => 'GI', 'name_en' => 'Gibraltarian', 'name_de' => 'Gibraltarisch', 'sort_order' => 1670],
            ['code' => 'GL', 'name_en' => 'Greenlandic', 'name_de' => 'Grönländisch', 'sort_order' => 1680],
            ['code' => 'GM', 'name_en' => 'Gambian', 'name_de' => 'Gambisch', 'sort_order' => 1690],
            ['code' => 'GN', 'name_en' => 'Guinean', 'name_de' => 'Guineisch', 'sort_order' => 1700],
            ['code' => 'GP', 'name_en' => 'Guadeloupean', 'name_de' => 'Guadeloupisch', 'sort_order' => 1710],
            ['code' => 'GQ', 'name_en' => 'Equatorial Guinean', 'name_de' => 'Äquatorialguineisch', 'sort_order' => 1720],
            ['code' => 'GS', 'name_en' => 'South Georgian', 'name_de' => 'Südgeorgisch', 'sort_order' => 1730],
            ['code' => 'GT', 'name_en' => 'Guatemalan', 'name_de' => 'Guatemaltekisch', 'sort_order' => 1740],
            ['code' => 'GU', 'name_en' => 'Guamanian', 'name_de' => 'Guamisch', 'sort_order' => 1750],
            ['code' => 'GW', 'name_en' => 'Bissau-Guinean', 'name_de' => 'Guinea-Bissauisch', 'sort_order' => 1760],
            ['code' => 'GY', 'name_en' => 'Guyanese', 'name_de' => 'Guyanisch', 'sort_order' => 1770],

            // H
            ['code' => 'HK', 'name_en' => 'Hong Konger', 'name_de' => 'Hongkong', 'sort_order' => 1780],
            ['code' => 'HM', 'name_en' => 'Heard and McDonald Islander', 'name_de' => 'Heard und McDonaldinseln', 'sort_order' => 1790],
            ['code' => 'HN', 'name_en' => 'Honduran', 'name_de' => 'Honduranisch', 'sort_order' => 1800],
            ['code' => 'HT', 'name_en' => 'Haitian', 'name_de' => 'Haitianisch', 'sort_order' => 1810],

            // I
            ['code' => 'ID', 'name_en' => 'Indonesian', 'name_de' => 'Indonesisch', 'sort_order' => 1820],
            ['code' => 'IL', 'name_en' => 'Israeli', 'name_de' => 'Israelisch', 'sort_order' => 1830],
            ['code' => 'IM', 'name_en' => 'Manx', 'name_de' => 'Manx', 'sort_order' => 1840],
            ['code' => 'IO', 'name_en' => 'British Indian Ocean Territory', 'name_de' => 'Britisches Territorium im Indischen Ozean', 'sort_order' => 1850],
            ['code' => 'IQ', 'name_en' => 'Iraqi', 'name_de' => 'Irakisch', 'sort_order' => 1860],
            ['code' => 'IR', 'name_en' => 'Iranian', 'name_de' => 'Iranisch', 'sort_order' => 1870],
            ['code' => 'IS', 'name_en' => 'Icelandic', 'name_de' => 'Isländisch', 'sort_order' => 1880],

            // J
            ['code' => 'JE', 'name_en' => 'Jersey', 'name_de' => 'Jersey', 'sort_order' => 1890],
            ['code' => 'JM', 'name_en' => 'Jamaican', 'name_de' => 'Jamaikanisch', 'sort_order' => 1900],
            ['code' => 'JO', 'name_en' => 'Jordanian', 'name_de' => 'Jordanisch', 'sort_order' => 1910],

            // K
            ['code' => 'KE', 'name_en' => 'Kenyan', 'name_de' => 'Kenianisch', 'sort_order' => 1920],
            ['code' => 'KG', 'name_en' => 'Kyrgyz', 'name_de' => 'Kirgisisch', 'sort_order' => 1930],
            ['code' => 'KH', 'name_en' => 'Cambodian', 'name_de' => 'Kambodschanisch', 'sort_order' => 1940],
            ['code' => 'KI', 'name_en' => 'I-Kiribati', 'name_de' => 'Kiribatisch', 'sort_order' => 1950],
            ['code' => 'KM', 'name_en' => 'Comorian', 'name_de' => 'Komorisch', 'sort_order' => 1960],
            ['code' => 'KN', 'name_en' => 'Kittitian or Nevisian', 'name_de' => 'Kittitisch', 'sort_order' => 1970],
            ['code' => 'KP', 'name_en' => 'North Korean', 'name_de' => 'Nordkoreanisch', 'sort_order' => 1980],
            ['code' => 'KW', 'name_en' => 'Kuwaiti', 'name_de' => 'Kuwaitisch', 'sort_order' => 1990],
            ['code' => 'KY', 'name_en' => 'Caymanian', 'name_de' => 'Caymanisch', 'sort_order' => 2000],
            ['code' => 'KZ', 'name_en' => 'Kazakhstani', 'name_de' => 'Kasachisch', 'sort_order' => 2010],

            // L
            ['code' => 'LA', 'name_en' => 'Laotian', 'name_de' => 'Laotisch', 'sort_order' => 2020],
            ['code' => 'LB', 'name_en' => 'Lebanese', 'name_de' => 'Libanesisch', 'sort_order' => 2030],
            ['code' => 'LC', 'name_en' => 'Saint Lucian', 'name_de' => 'St. Lucianisch', 'sort_order' => 2040],
            ['code' => 'LI', 'name_en' => 'Liechtensteiner', 'name_de' => 'Liechtensteinisch', 'sort_order' => 2050],
            ['code' => 'LK', 'name_en' => 'Sri Lankan', 'name_de' => 'Sri-Lankisch', 'sort_order' => 2060],
            ['code' => 'LR', 'name_en' => 'Liberian', 'name_de' => 'Liberianisch', 'sort_order' => 2070],
            ['code' => 'LS', 'name_en' => 'Basotho', 'name_de' => 'Lesothisch', 'sort_order' => 2080],
            ['code' => 'LT', 'name_en' => 'Lithuanian', 'name_de' => 'Litauisch', 'sort_order' => 2090],
            ['code' => 'LV', 'name_en' => 'Latvian', 'name_de' => 'Lettisch', 'sort_order' => 2100],
            ['code' => 'LY', 'name_en' => 'Libyan', 'name_de' => 'Libysch', 'sort_order' => 2110],

            // M
            ['code' => 'MA', 'name_en' => 'Moroccan', 'name_de' => 'Marokkanisch', 'sort_order' => 2120],
            ['code' => 'MC', 'name_en' => 'Monegasque', 'name_de' => 'Monegassisch', 'sort_order' => 2130],
            ['code' => 'MD', 'name_en' => 'Moldovan', 'name_de' => 'Moldauisch', 'sort_order' => 2140],
            ['code' => 'ME', 'name_en' => 'Montenegrin', 'name_de' => 'Montenegrinisch', 'sort_order' => 2150],
            ['code' => 'MF', 'name_en' => 'Saint Martin', 'name_de' => 'Saint-Martinisch', 'sort_order' => 2160],
            ['code' => 'MG', 'name_en' => 'Malagasy', 'name_de' => 'Madagassisch', 'sort_order' => 2170],
            ['code' => 'MH', 'name_en' => 'Marshallese', 'name_de' => 'Marshallisch', 'sort_order' => 2180],
            ['code' => 'MK', 'name_en' => 'Macedonian', 'name_de' => 'Mazedonisch', 'sort_order' => 2190],
            ['code' => 'ML', 'name_en' => 'Malian', 'name_de' => 'Malisch', 'sort_order' => 2200],
            ['code' => 'MM', 'name_en' => 'Burmese', 'name_de' => 'Birmanisch', 'sort_order' => 2210],
            ['code' => 'MN', 'name_en' => 'Mongolian', 'name_de' => 'Mongolisch', 'sort_order' => 2220],
            ['code' => 'MO', 'name_en' => 'Macanese', 'name_de' => 'Macauisch', 'sort_order' => 2230],
            ['code' => 'MP', 'name_en' => 'Northern Mariana Islander', 'name_de' => 'Nördliche Marianen', 'sort_order' => 2240],
            ['code' => 'MQ', 'name_en' => 'Martinican', 'name_de' => 'Martiniquisch', 'sort_order' => 2250],
            ['code' => 'MR', 'name_en' => 'Mauritanian', 'name_de' => 'Mauretanisch', 'sort_order' => 2260],
            ['code' => 'MS', 'name_en' => 'Montserratian', 'name_de' => 'Montserratisch', 'sort_order' => 2270],
            ['code' => 'MT', 'name_en' => 'Maltese', 'name_de' => 'Maltesisch', 'sort_order' => 2280],
            ['code' => 'MU', 'name_en' => 'Mauritian', 'name_de' => 'Mauritisch', 'sort_order' => 2290],
            ['code' => 'MV', 'name_en' => 'Maldivian', 'name_de' => 'Maledivisch', 'sort_order' => 2300],
            ['code' => 'MW', 'name_en' => 'Malawian', 'name_de' => 'Malawisch', 'sort_order' => 2310],
            ['code' => 'MY', 'name_en' => 'Malaysian', 'name_de' => 'Malaysisch', 'sort_order' => 2320],
            ['code' => 'MZ', 'name_en' => 'Mozambican', 'name_de' => 'Mosambikanisch', 'sort_order' => 2330],

            // N
            ['code' => 'NA', 'name_en' => 'Namibian', 'name_de' => 'Namibisch', 'sort_order' => 2340],
            ['code' => 'NC', 'name_en' => 'New Caledonian', 'name_de' => 'Neukaledonisch', 'sort_order' => 2350],
            ['code' => 'NE', 'name_en' => 'Nigerien', 'name_de' => 'Nigrisch', 'sort_order' => 2360],
            ['code' => 'NF', 'name_en' => 'Norfolk Islander', 'name_de' => 'Norfolkinsel', 'sort_order' => 2370],
            ['code' => 'NG', 'name_en' => 'Nigerian', 'name_de' => 'Nigerianisch', 'sort_order' => 2380],
            ['code' => 'NI', 'name_en' => 'Nicaraguan', 'name_de' => 'Nicaraguanisch', 'sort_order' => 2390],
            ['code' => 'NP', 'name_en' => 'Nepalese', 'name_de' => 'Nepalesisch', 'sort_order' => 2400],
            ['code' => 'NR', 'name_en' => 'Nauruan', 'name_de' => 'Nauruisch', 'sort_order' => 2410],
            ['code' => 'NU', 'name_en' => 'Niuean', 'name_de' => 'Niueanisch', 'sort_order' => 2420],

            // O
            ['code' => 'OM', 'name_en' => 'Omani', 'name_de' => 'Omanisch', 'sort_order' => 2430],

            // P
            ['code' => 'PA', 'name_en' => 'Panamanian', 'name_de' => 'Panamaisch', 'sort_order' => 2440],
            ['code' => 'PE', 'name_en' => 'Peruvian', 'name_de' => 'Peruanisch', 'sort_order' => 2450],
            ['code' => 'PF', 'name_en' => 'French Polynesian', 'name_de' => 'Französisch-Polynesisch', 'sort_order' => 2460],
            ['code' => 'PG', 'name_en' => 'Papua New Guinean', 'name_de' => 'Papua-Neuguineisch', 'sort_order' => 2470],
            ['code' => 'PH', 'name_en' => 'Philippine', 'name_de' => 'Philippinisch', 'sort_order' => 2480],
            ['code' => 'PK', 'name_en' => 'Pakistani', 'name_de' => 'Pakistanisch', 'sort_order' => 2490],
            ['code' => 'PM', 'name_en' => 'Saint-Pierrais or Miquelonnais', 'name_de' => 'Saint-Pierre und Miquelon', 'sort_order' => 2500],
            ['code' => 'PN', 'name_en' => 'Pitcairn Islander', 'name_de' => 'Pitcairninseln', 'sort_order' => 2510],
            ['code' => 'PR', 'name_en' => 'Puerto Rican', 'name_de' => 'Puerto-Ricanisch', 'sort_order' => 2520],
            ['code' => 'PS', 'name_en' => 'Palestinian', 'name_de' => 'Palästinensisch', 'sort_order' => 2530],
            ['code' => 'PW', 'name_en' => 'Palauan', 'name_de' => 'Palauisch', 'sort_order' => 2540],
            ['code' => 'PY', 'name_en' => 'Paraguayan', 'name_de' => 'Paraguayisch', 'sort_order' => 2550],

            // Q
            ['code' => 'QA', 'name_en' => 'Qatari', 'name_de' => 'Katarisch', 'sort_order' => 2560],

            // R
            ['code' => 'RE', 'name_en' => 'Réunionese', 'name_de' => 'Réunionisch', 'sort_order' => 2570],
            ['code' => 'RS', 'name_en' => 'Serbian', 'name_de' => 'Serbisch', 'sort_order' => 2580],
            ['code' => 'RW', 'name_en' => 'Rwandan', 'name_de' => 'Ruandisch', 'sort_order' => 2590],

            // S
            ['code' => 'SA', 'name_en' => 'Saudi', 'name_de' => 'Saudi-Arabisch', 'sort_order' => 2600],
            ['code' => 'SB', 'name_en' => 'Solomon Islander', 'name_de' => 'Salomonisch', 'sort_order' => 2610],
            ['code' => 'SC', 'name_en' => 'Seychellois', 'name_de' => 'Seychellisch', 'sort_order' => 2620],
            ['code' => 'SD', 'name_en' => 'Sudanese', 'name_de' => 'Sudanesisch', 'sort_order' => 2630],
            ['code' => 'SG', 'name_en' => 'Singaporean', 'name_de' => 'Singapurisch', 'sort_order' => 2640],
            ['code' => 'SH', 'name_en' => 'Saint Helenian', 'name_de' => 'St. Helenisch', 'sort_order' => 2650],
            ['code' => 'SJ', 'name_en' => 'Svalbard and Jan Mayen', 'name_de' => 'Svalbard und Jan Mayen', 'sort_order' => 2660],
            ['code' => 'SL', 'name_en' => 'Sierra Leonean', 'name_de' => 'Sierra-Leonisch', 'sort_order' => 2670],
            ['code' => 'SM', 'name_en' => 'Sammarinese', 'name_de' => 'San-Marinesisch', 'sort_order' => 2680],
            ['code' => 'SN', 'name_en' => 'Senegalese', 'name_de' => 'Senegalesisch', 'sort_order' => 2690],
            ['code' => 'SO', 'name_en' => 'Somali', 'name_de' => 'Somalisch', 'sort_order' => 2700],
            ['code' => 'SR', 'name_en' => 'Surinamese', 'name_de' => 'Surinamisch', 'sort_order' => 2710],
            ['code' => 'SS', 'name_en' => 'South Sudanese', 'name_de' => 'Südsudanesisch', 'sort_order' => 2720],
            ['code' => 'ST', 'name_en' => 'Sao Tomean', 'name_de' => 'São-toméisch', 'sort_order' => 2730],
            ['code' => 'SV', 'name_en' => 'Salvadoran', 'name_de' => 'Salvadorianisch', 'sort_order' => 2740],
            ['code' => 'SX', 'name_en' => 'Sint Maarten', 'name_de' => 'Sint Maarten', 'sort_order' => 2750],
            ['code' => 'SY', 'name_en' => 'Syrian', 'name_de' => 'Syrisch', 'sort_order' => 2760],
            ['code' => 'SZ', 'name_en' => 'Swazi', 'name_de' => 'Eswatinisch', 'sort_order' => 2770],

            // T
            ['code' => 'TC', 'name_en' => 'Turks and Caicos Islander', 'name_de' => 'Turks- und Caicosinseln', 'sort_order' => 2780],
            ['code' => 'TD', 'name_en' => 'Chadian', 'name_de' => 'Tschadisch', 'sort_order' => 2790],
            ['code' => 'TF', 'name_en' => 'French Southern Territories', 'name_de' => 'Französische Süd- und Antarktisgebiete', 'sort_order' => 2800],
            ['code' => 'TG', 'name_en' => 'Togolese', 'name_de' => 'Togoisch', 'sort_order' => 2810],
            ['code' => 'TH', 'name_en' => 'Thai', 'name_de' => 'Thailändisch', 'sort_order' => 2820],
            ['code' => 'TJ', 'name_en' => 'Tajik', 'name_de' => 'Tadschikisch', 'sort_order' => 2830],
            ['code' => 'TK', 'name_en' => 'Tokelauan', 'name_de' => 'Tokelauisch', 'sort_order' => 2840],
            ['code' => 'TL', 'name_en' => 'Timorese', 'name_de' => 'Timoresisch', 'sort_order' => 2850],
            ['code' => 'TM', 'name_en' => 'Turkmen', 'name_de' => 'Turkmenisch', 'sort_order' => 2860],
            ['code' => 'TN', 'name_en' => 'Tunisian', 'name_de' => 'Tunesisch', 'sort_order' => 2870],
            ['code' => 'TO', 'name_en' => 'Tongan', 'name_de' => 'Tongaisch', 'sort_order' => 2880],
            ['code' => 'TT', 'name_en' => 'Trinidadian or Tobagonian', 'name_de' => 'Trinidadisch', 'sort_order' => 2890],
            ['code' => 'TV', 'name_en' => 'Tuvaluan', 'name_de' => 'Tuvaluisch', 'sort_order' => 2900],
            ['code' => 'TW', 'name_en' => 'Taiwanese', 'name_de' => 'Taiwanisch', 'sort_order' => 2910],
            ['code' => 'TZ', 'name_en' => 'Tanzanian', 'name_de' => 'Tansanisch', 'sort_order' => 2920],

            // U
            ['code' => 'UG', 'name_en' => 'Ugandan', 'name_de' => 'Ugandisch', 'sort_order' => 2930],
            ['code' => 'UM', 'name_en' => 'U.S. Minor Outlying Islands', 'name_de' => 'Kleinere Inselbesitzungen der Vereinigten Staaten', 'sort_order' => 2940],
            ['code' => 'UY', 'name_en' => 'Uruguayan', 'name_de' => 'Uruguayisch', 'sort_order' => 2950],
            ['code' => 'UZ', 'name_en' => 'Uzbek', 'name_de' => 'Usbekisch', 'sort_order' => 2960],

            // V
            ['code' => 'VA', 'name_en' => 'Vatican', 'name_de' => 'Vatikanisch', 'sort_order' => 2970],
            ['code' => 'VC', 'name_en' => 'Saint Vincentian', 'name_de' => 'St. Vincentisch', 'sort_order' => 2980],
            ['code' => 'VE', 'name_en' => 'Venezuelan', 'name_de' => 'Venezolanisch', 'sort_order' => 2990],
            ['code' => 'VG', 'name_en' => 'British Virgin Islander', 'name_de' => 'Britische Jungferninseln', 'sort_order' => 3000],
            ['code' => 'VI', 'name_en' => 'U.S. Virgin Islander', 'name_de' => 'Amerikanische Jungferninseln', 'sort_order' => 3010],
            ['code' => 'VN', 'name_en' => 'Vietnamese', 'name_de' => 'Vietnamesisch', 'sort_order' => 3020],
            ['code' => 'VU', 'name_en' => 'Ni-Vanuatu', 'name_de' => 'Vanuatuisch', 'sort_order' => 3030],

            // W
            ['code' => 'WF', 'name_en' => 'Wallisian or Futunan', 'name_de' => 'Wallis und Futuna', 'sort_order' => 3040],
            ['code' => 'WS', 'name_en' => 'Samoan', 'name_de' => 'Samoanisch', 'sort_order' => 3050],

            // X
            ['code' => 'XK', 'name_en' => 'Kosovar', 'name_de' => 'Kosovarisch', 'sort_order' => 3060],

            // Y
            ['code' => 'YE', 'name_en' => 'Yemeni', 'name_de' => 'Jemenitisch', 'sort_order' => 3070],
            ['code' => 'YT', 'name_en' => 'Mahoran', 'name_de' => 'Mayotte', 'sort_order' => 3080],

            // Z
            ['code' => 'ZM', 'name_en' => 'Zambian', 'name_de' => 'Sambisch', 'sort_order' => 3090],
            ['code' => 'ZW', 'name_en' => 'Zimbabwean', 'name_de' => 'Simbabwisch', 'sort_order' => 3100],
        ];

        foreach ($nationalities as $nationality) {
            // Check if already exists (to avoid duplicates if migration runs twice)
            $exists = DB::table('nationalities')->where('code', $nationality['code'])->exists();
            if (! $exists) {
                DB::table('nationalities')->insert([
                    'code' => $nationality['code'],
                    'name_en' => $nationality['name_en'],
                    'name_de' => $nationality['name_de'],
                    'sort_order' => $nationality['sort_order'],
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (\Illuminate\Support\Facades\Schema::getConnection()->getDriverName() === 'sqlite') {
            return;
        }

        // Delete all nationalities added in this migration (sort_order >= 1000)
        DB::table('nationalities')->where('sort_order', '>=', 1000)->delete();
    }
};
