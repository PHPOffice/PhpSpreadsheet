<?php

declare(strict_types=1);

use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

//  value, format, result

return [
    [
        '0.0',
        0.0,
        '0.0',
    ],
    [
        '0',
        0.0,
        '0',
    ],
    [
        '0.0',
        0,
        '0.0',
    ],
    [
        '0',
        0,
        '0',
    ],
    [
        '0',
        0,
        '##0',
    ],
    [
        '12.00',
        12,
        '#.0#',
    ],
    [
        '0.1',
        0.10000000000000001,
        '0.0',
    ],
    [
        '0',
        0.10000000000000001,
        '0',
    ],
    [
        '5.556',
        5.5555000000000003,
        '0.###',
    ],
    [
        '5.556',
        5.5555000000000003,
        '0.0##',
    ],
    [
        '5.556',
        5.5555000000000003,
        '0.00#',
    ],
    [
        '12 345.67',
        12345.67,
        '#\ ##0.00',
    ],
    [
        '1234 567.00',
        1234567.00,
        '#\ ##0.00',
    ],
    [
        '5.556',
        5.5555000000000003,
        '0.000',
    ],
    [
        '5.5555',
        5.5555000000000003,
        '0.0000',
    ],
    [
        '12,345.68',
        12345.678900000001,
        '#,##0.00',
    ],
    [
        '12,345.679',
        12345.678900000001,
        '#,##0.000',
    ],
    [
        '12.34 kg',
        12.34,
        '0.00 "kg"',
    ],
    [
        'kg 12.34',
        12.34,
        '"kg" 0.00',
    ],
    [
        '12.34 kg.',
        12.34,
        '0.00 "kg."',
    ],
    [
        'kg. 12.34',
        12.34,
        '"kg." 0.00',
    ],
    [
        '£ 12,345.68',
        12345.678900000001,
        '£ #,##0.00',
    ],
    [
        '$ 12,345.679',
        12345.678900000001,
        '$ #,##0.000',
    ],
    [
        '12,345.679 €',
        12345.678900000001,
        '#,##0.000\ [$€-1]',
    ],
    [
        '12,345.679 $',
        12345.678900000001,
        '#,##0.000\ [$]',
    ],
    'Spacing Character' => [
        '826.00  €',
        826,
        '#,##0.00 __€',
    ],
    [
        '5.68',
        5.6788999999999996,
        '#,##0.00',
    ],
    [
        '12,000',
        12000,
        '#,###',
    ],
    [
        '12',
        12000,
        '#,',
    ],
    // Scaling test
    [
        '12.2',
        12200000,
        '0.0,,',
    ],
    // Percentage
    [
        '12%',
        0.12,
        '0%',
    ],
    [
        '8%',
        0.080000000000000002,
        '0%',
    ],
    [
        '80%',
        0.80000000000000004,
        '0%',
    ],
    [
        '280%',
        2.7999999999999998,
        '0%',
    ],
    [
        '$125.74 Surplus',
        125.73999999999999,
        '$0.00" Surplus";$-0.00" Shortage"',
    ],
    [
        '$-125.74 Shortage',
        -125.73999999999999,
        '$0.00" Surplus";$-0.00" Shortage"',
    ],
    [
        '$125.74 Shortage',
        -125.73999999999999,
        '$0.00" Surplus";$0.00" Shortage"',
    ],
    [
        '12%',
        0.123,
        '0%',
    ],
    [
        '-9.1%',
        -0.091,
        '0.0%',
    ],
    [
        '-99.1%',
        -0.991,
        '0.0%',
    ],
    [
        '-9.10%',
        -0.091,
        '0.00%',
    ],
    [
        '-99.10%',
        -0.991,
        '0.00%',
    ],
    [
        '10%',
        0.1,
        '0%',
    ],
    [
        '10.0%',
        0.1,
        '0.0%',
    ],
    [
        '-12%',
        -0.123,
        '0%',
    ],
    [
        '12.3  %',
        0.123,
        '0.?? %',
    ],
    [
        '12.35 %',
        0.12345,
        '0.?? %',
    ],
    [
        '12.345  %',
        0.12345,
        '0.00?? %',
    ],
    [
        '12.3457 %',
        0.123456789,
        '0.00?? %',
    ],
    [
        '-12.3  %',
        -0.123,
        '0.?? %',
    ],
    [
        '12.30 %age',
        0.123,
        '0.00 %"age"',
    ],
    [
        '-12.30 %age',
        -0.123,
        '0.00 %"age"',
    ],
    [
        '12.30%',
        0.123,
        '0.00%;(0.00%)',
    ],
    [
        '(12.30%)',
        -0.123,
        '0.00%;(0.00%)',
    ],
    [
        '12.30% ',
        0.123,
        '0.00%_;( 0.00% )',
    ],
    [
        '( 12.30% )',
        -0.123,
        '_(0.00%_;( 0.00% )',
    ],
    // Complex formats
    [
        '(001) 2-3456-789',
        123456789,
        '(000) 0-0000-000',
    ],
    [
        '0 (+00) 0123 45 67 89',
        123456789,
        '0 (+00) 0000 00 00 00',
    ],
    [
        '002-01-0035-7',
        20100357,
        '000-00-0000-0',
    ],
    [
        '002-01-00.35-7',
        20100.357,
        '000-00-00.00-0',
    ],
    [
        '002.01.0035.7',
        20100357,
        '000\.00\.0000\.0',
    ],
    [
        '002.01.00.35.7',
        20100.357,
        '000\.00\.00.00\.0',
    ],
    [
        '002.01.00.35.70',
        20100.357,
        '000\.00\.00.00\.00',
    ],
    [
        '12345:67:89',
        123456789,
        '0000:00:00',
    ],
    [
        '-12345:67:89',
        -123456789,
        '0000:00:00',
    ],
    [
        '12345:67.89',
        1234567.8899999999,
        '0000:00.00',
    ],
    [
        '-12345:67.89',
        -1234567.8899999999,
        '0000:00.00',
    ],
    [
        '18.952',
        18.952,
        '[$-409]General',
    ],
    [
        '9.98',
        9.98,
        '[$-409]#,##0.00;-#,##0.00',
    ],
    [
        '18.952',
        18.952,
        '[$-1010409]General',
    ],
    [
        '9.98',
        9.98,
        '[$-1010409]#,##0.00;-#,##0.00',
    ],
    [
        ' $ 23.06 ',
        23.0597,
        '_("$"* #,##0.00_);_("$"* \(#,##0.00\);_("$"* "-"??_);_(@_)',
    ],
    [
        ' € (13.03)',
        -13.0316,
        '_("€"* #,##0.00_);_("€"* \(#,##0.00\);_("€"* "-"??_);_(@_)',
    ],
    [
        ' € 11.70 ',
        11.7,
        '_-€* #,##0.00_-;"-€"* #,##0.00_-;_-€* -??_-;_-@_-',
    ],
    [
        '-€ 12.14 ',
        -12.14,
        '_-€* #,##0.00_-;"-€"* #,##0.00_-;_-€* -??_-;_-@_-',
    ],
    [
        ' € -   ',
        0,
        '_-€* #,##0.00_-;"-€"* #,##0.00_-;_-€* -??_-;_-@_-',
    ],
    [
        'test',
        'test',
        '_-€* #,##0.00_-;"-€"* #,##0.00_-;_-€* -??_-;_-@_-',
    ],
    // String masks (ie. @)
    [
        'World',
        'World',
        '@',
    ],
    [
        'Hello World',
        'World',
        'Hello @',
    ],
    [
        'Hello World',
        'World',
        '"Hello "@',
    ],
    [
        'Meet me @ The Boathouse @ 16:30',
        'The Boathouse',
        '"Meet me @ "@" @ 16:30"',
    ],
    // Named colours
    // Simple color
    [
        '12345',
        12345,
        '[Green]General',
    ],
    [
        '12345',
        12345,
        '[GrEeN]General',
    ],
    [
        '-70',
        -70,
        '#,##0;[Red]-#,##0',
    ],
    [
        '-12,345',
        -12345,
        '#,##0;[Red]-#,##0',
    ],
    // Multiple colors
    [
        '12345',
        12345,
        '[Blue]0;[Red]0-',
    ],
    [
        '12345-',
        -12345,
        '[BLUE]0;[red]0-',
    ],
    [
        '12345-',
        -12345,
        '[blue]0;[RED]0-',
    ],
    // Multiple colors with text substitution
    [
        'Positive',
        12,
        '[Green]"Positive";[Red]"Negative";[Blue]"Zero"',
    ],
    [
        'Zero',
        0,
        '[Green]"Positive";[Red]"Negative";[Blue]"Zero"',
    ],
    [
        'Negative',
        -2,
        '[Green]"Positive";[Red]"Negative";[Blue]"Zero"',
    ],
    // Colour palette index
    [
        '+710',
        710,
        '[color 10]+#,##0;[color 12]-#,##0',
    ],
    [
        '-710',
        -710,
        '[color 10]+#,##0;[color 12]-#,##0',
    ],
    // Colour palette index
    [
        '+710',
        710,
        '[color10]+#,##0;[color12]-#,##0',
    ],
    [
        '-710',
        -710,
        '[color10]+#,##0;[color12]-#,##0',
    ],
    [
        '-710',
        -710,
        '[color01]+#,##0;[color02]-#,##0',
    ],
    [
        '-710',
        -710,
        '[color08]+#,##0;[color09]-#,##0',
    ],
    [
        '-710',
        -710,
        '[color55]+#,##0;[color56]-#,##0',
    ],
    // Value break points
    [
        '<=3500 red',
        3500,
        '[Green][=17]"=17 green";[Red][<=3500]"<=3500 red";[Blue]"Zero"',
    ],
    [
        '=17 green',
        17,
        '[Green][=17]"=17 green";[Red][<=3500]"<=3500 red";[Blue]"Zero"',
    ],
    [
        '<>25 green',
        17,
        '[Green][<>25]"<>25 green";[Red]"else red"',
    ],
    [
        'else red',
        25,
        '[Green][<>25]"<>25 green";[Red]"else red"',
    ],
    // Leading/trailing quotes in mask
    [
        '$12.34 ',
        12.34,
        '$#,##0.00_;[RED]"($"#,##0.00")"',
    ],
    [
        '($12.34)',
        -12.34,
        '$#,##0.00_;[RED]"($"#,##0.00")"',
    ],
    [
        'pfx. 25.00',
        25,
        '"pfx." 0.00;"pfx." -0.00;"pfx." 0.00;',
    ],
    [
        'pfx. 25.20',
        25.2,
        '"pfx." 0.00;"pfx." -0.00;"pfx." 0.00;',
    ],
    [
        'pfx. -25.20',
        -25.2,
        '"pfx." 0.00;"pfx." -0.00;"pfx." 0.00;',
    ],
    [
        'pfx. 25.26',
        25.255555555555555,
        '"pfx." 0.00;"pfx." -0.00;"pfx." 0.00;',
    ],
    [
        '1',
        '1.000',
        NumberFormat::FORMAT_NUMBER,
    ],
    [
        '-1',
        '-1.000',
        NumberFormat::FORMAT_NUMBER,
    ],
    [
        '1',
        '1',
        NumberFormat::FORMAT_NUMBER,
    ],
    [
        '-1',
        '-1',
        NumberFormat::FORMAT_NUMBER,
    ],
    [
        '0',
        '0',
        NumberFormat::FORMAT_NUMBER,
    ],
    [
        '0',
        '-0',
        NumberFormat::FORMAT_NUMBER,
    ],
    [
        '1',
        '1.1',
        NumberFormat::FORMAT_NUMBER,
    ],
    [
        '1',
        '1.4',
        NumberFormat::FORMAT_NUMBER,
    ],
    [
        '2',
        '1.5',
        NumberFormat::FORMAT_NUMBER,
    ],
    [
        '2',
        '1.9',
        NumberFormat::FORMAT_NUMBER,
    ],
    [
        '1.0',
        '1.000',
        NumberFormat::FORMAT_NUMBER_0,
    ],
    [
        '-1.0',
        '-1.000',
        NumberFormat::FORMAT_NUMBER_0,
    ],
    [
        '1.0',
        '1',
        NumberFormat::FORMAT_NUMBER_0,
    ],
    [
        '-1.0',
        '-1',
        NumberFormat::FORMAT_NUMBER_0,
    ],
    [
        '1.0',
        '1',
        NumberFormat::FORMAT_NUMBER_0,
    ],
    [
        '0.0',
        '0',
        NumberFormat::FORMAT_NUMBER_0,
    ],
    [
        '0.0',
        '-0',
        NumberFormat::FORMAT_NUMBER_0,
    ],
    [
        '1.1',
        '1.11',
        NumberFormat::FORMAT_NUMBER_0,
    ],
    [
        '1.1',
        '1.14',
        NumberFormat::FORMAT_NUMBER_0,
    ],
    [
        '1.2',
        '1.15',
        NumberFormat::FORMAT_NUMBER_0,
    ],
    [
        '1.2',
        '1.19',
        NumberFormat::FORMAT_NUMBER_0,
    ],
    [
        '0.00',
        '0',
        NumberFormat::FORMAT_NUMBER_00,
    ],
    [
        '1.00',
        '1',
        NumberFormat::FORMAT_NUMBER_00,
    ],
    [
        '1.11',
        '1.111',
        NumberFormat::FORMAT_NUMBER_00,
    ],
    [
        '1.11',
        '1.114',
        NumberFormat::FORMAT_NUMBER_00,
    ],
    [
        '1.12',
        '1.115',
        NumberFormat::FORMAT_NUMBER_00,
    ],
    [
        '1.12',
        '1.119',
        NumberFormat::FORMAT_NUMBER_00,
    ],
    [
        '0.00',
        '-0',
        NumberFormat::FORMAT_NUMBER_00,
    ],
    [
        '-1.00',
        '-1',
        NumberFormat::FORMAT_NUMBER_00,
    ],
    [
        '-1.11',
        '-1.111',
        NumberFormat::FORMAT_NUMBER_00,
    ],
    [
        '-1.11',
        '-1.114',
        NumberFormat::FORMAT_NUMBER_00,
    ],
    [
        '-1.12',
        '-1.115',
        NumberFormat::FORMAT_NUMBER_00,
    ],
    [
        '-1.12',
        '-1.119',
        NumberFormat::FORMAT_NUMBER_00,
    ],
    [
        '0.00',
        '0',
        NumberFormat::FORMAT_NUMBER_COMMA_SEPARATED1,
    ],
    [
        '1,000.00',
        '1000',
        NumberFormat::FORMAT_NUMBER_COMMA_SEPARATED1,
    ],
    [
        '1,111.11',
        '1111.111',
        NumberFormat::FORMAT_NUMBER_COMMA_SEPARATED1,
    ],
    [
        '1,111.11',
        '1111.114',
        NumberFormat::FORMAT_NUMBER_COMMA_SEPARATED1,
    ],
    [
        '1,111.12',
        '1111.115',
        NumberFormat::FORMAT_NUMBER_COMMA_SEPARATED1,
    ],
    [
        '1,111.12',
        '1111.119',
        NumberFormat::FORMAT_NUMBER_COMMA_SEPARATED1,
    ],
    [
        '0.00',
        '-0',
        NumberFormat::FORMAT_NUMBER_COMMA_SEPARATED1,
    ],
    [
        '-1,111.00',
        '-1111',
        NumberFormat::FORMAT_NUMBER_COMMA_SEPARATED1,
    ],
    [
        '-1,111.11',
        '-1111.111',
        NumberFormat::FORMAT_NUMBER_COMMA_SEPARATED1,
    ],
    [
        '-1,111.11',
        '-1111.114',
        NumberFormat::FORMAT_NUMBER_COMMA_SEPARATED1,
    ],
    [
        '-1,111.12',
        '-1111.115',
        NumberFormat::FORMAT_NUMBER_COMMA_SEPARATED1,
    ],
    [
        '-1,111.12',
        '-1111.119',
        NumberFormat::FORMAT_NUMBER_COMMA_SEPARATED1,
    ],
    [
        '0.00 ',
        '0',
        NumberFormat::FORMAT_NUMBER_COMMA_SEPARATED2,
    ],
    [
        '1,000.00 ',
        '1000',
        NumberFormat::FORMAT_NUMBER_COMMA_SEPARATED2,
    ],
    [
        '1,111.11 ',
        '1111.111',
        NumberFormat::FORMAT_NUMBER_COMMA_SEPARATED2,
    ],
    [
        '1,111.11 ',
        '1111.114',
        NumberFormat::FORMAT_NUMBER_COMMA_SEPARATED2,
    ],
    [
        '1,111.12 ',
        '1111.115',
        NumberFormat::FORMAT_NUMBER_COMMA_SEPARATED2,
    ],
    [
        '1,111.12 ',
        '1111.119',
        NumberFormat::FORMAT_NUMBER_COMMA_SEPARATED2,
    ],
    [
        '0.00 ',
        '-0',
        NumberFormat::FORMAT_NUMBER_COMMA_SEPARATED2,
    ],
    [
        '-1,111.00 ',
        '-1111',
        NumberFormat::FORMAT_NUMBER_COMMA_SEPARATED2,
    ],
    [
        '-1,111.11 ',
        '-1111.111',
        NumberFormat::FORMAT_NUMBER_COMMA_SEPARATED2,
    ],
    [
        '-1,111.11 ',
        '-1111.114',
        NumberFormat::FORMAT_NUMBER_COMMA_SEPARATED2,
    ],
    [
        '-1,111.12 ',
        '-1111.115',
        NumberFormat::FORMAT_NUMBER_COMMA_SEPARATED2,
    ],
    [
        '-1,111.12 ',
        '-1111.119',
        NumberFormat::FORMAT_NUMBER_COMMA_SEPARATED2,
    ],
    [
        '0%',
        '0',
        NumberFormat::FORMAT_PERCENTAGE,
    ],
    [
        '1%',
        '0.01',
        NumberFormat::FORMAT_PERCENTAGE,
    ],
    [
        '1%',
        '0.011',
        NumberFormat::FORMAT_PERCENTAGE,
    ],
    [
        '1%',
        '0.014',
        NumberFormat::FORMAT_PERCENTAGE,
    ],
    [
        '2%',
        '0.015',
        NumberFormat::FORMAT_PERCENTAGE,
    ],
    [
        '2%',
        '0.019',
        NumberFormat::FORMAT_PERCENTAGE,
    ],
    [
        '0%',
        '-0',
        NumberFormat::FORMAT_PERCENTAGE,
    ],
    [
        '-1%',
        '-0.01',
        NumberFormat::FORMAT_PERCENTAGE,
    ],
    [
        '-1%',
        '-0.011',
        NumberFormat::FORMAT_PERCENTAGE,
    ],
    [
        '-1%',
        '-0.014',
        NumberFormat::FORMAT_PERCENTAGE,
    ],
    [
        '-2%',
        '-0.015',
        NumberFormat::FORMAT_PERCENTAGE,
    ],
    [
        '-2%',
        '-0.019',
        NumberFormat::FORMAT_PERCENTAGE,
    ],
    [
        '0.0%',
        '0',
        NumberFormat::FORMAT_PERCENTAGE_0,
    ],
    [
        '1.0%',
        '0.01',
        NumberFormat::FORMAT_PERCENTAGE_0,
    ],
    [
        '1.1%',
        '0.011',
        NumberFormat::FORMAT_PERCENTAGE_0,
    ],
    [
        '1.1%',
        '0.0114',
        NumberFormat::FORMAT_PERCENTAGE_0,
    ],
    [
        '1.2%',
        '0.0115',
        NumberFormat::FORMAT_PERCENTAGE_0,
    ],
    [
        '1.2%',
        '0.0119',
        NumberFormat::FORMAT_PERCENTAGE_0,
    ],
    [
        '0.0%',
        '-0',
        NumberFormat::FORMAT_PERCENTAGE_0,
    ],
    [
        '-1.0%',
        '-0.01',
        NumberFormat::FORMAT_PERCENTAGE_0,
    ],
    [
        '-1.1%',
        '-0.011',
        NumberFormat::FORMAT_PERCENTAGE_0,
    ],
    [
        '-1.1%',
        '-0.0114',
        NumberFormat::FORMAT_PERCENTAGE_0,
    ],
    [
        '-1.2%',
        '-0.0115',
        NumberFormat::FORMAT_PERCENTAGE_0,
    ],
    [
        '-1.2%',
        '-0.0119',
        NumberFormat::FORMAT_PERCENTAGE_0,
    ],
    [
        '0.00%',
        '0',
        NumberFormat::FORMAT_PERCENTAGE_00,
    ],
    [
        '1.00%',
        '0.01',
        NumberFormat::FORMAT_PERCENTAGE_00,
    ],
    [
        '1.11%',
        '0.0111',
        NumberFormat::FORMAT_PERCENTAGE_00,
    ],
    [
        '1.11%',
        '0.01114',
        NumberFormat::FORMAT_PERCENTAGE_00,
    ],
    [
        '1.12%',
        '0.01115',
        NumberFormat::FORMAT_PERCENTAGE_00,
    ],
    [
        '1.12%',
        '0.01119',
        NumberFormat::FORMAT_PERCENTAGE_00,
    ],
    [
        '0.00%',
        '-0',
        NumberFormat::FORMAT_PERCENTAGE_00,
    ],
    [
        '-1.00%',
        '-0.01',
        NumberFormat::FORMAT_PERCENTAGE_00,
    ],
    [
        '-1.11%',
        '-0.0111',
        NumberFormat::FORMAT_PERCENTAGE_00,
    ],
    [
        '-1.11%',
        '-0.01114',
        NumberFormat::FORMAT_PERCENTAGE_00,
    ],
    [
        '-1.12%',
        '-0.01115',
        NumberFormat::FORMAT_PERCENTAGE_00,
    ],
    [
        '-1.12%',
        '-0.01119',
        NumberFormat::FORMAT_PERCENTAGE_00,
    ],
    [
        '$0.00 ',
        '0',
        NumberFormat::FORMAT_CURRENCY_USD,
    ],
    [
        '$1,000.00 ',
        '1000',
        NumberFormat::FORMAT_CURRENCY_USD,
    ],
    [
        '$1,111.11 ',
        '1111.111',
        NumberFormat::FORMAT_CURRENCY_USD,
    ],
    [
        '$1,111.11 ',
        '1111.114',
        NumberFormat::FORMAT_CURRENCY_USD,
    ],
    [
        '$1,111.12 ',
        '1111.115',
        NumberFormat::FORMAT_CURRENCY_USD,
    ],
    [
        '$1,111.12 ',
        '1111.119',
        NumberFormat::FORMAT_CURRENCY_USD,
    ],
    [
        '$0.00 ',
        '-0',
        NumberFormat::FORMAT_CURRENCY_USD,
    ],
    [
        '$-1,111.00 ',
        '-1111',
        NumberFormat::FORMAT_CURRENCY_USD,
    ],
    [
        '$-1,111.11 ',
        '-1111.111',
        NumberFormat::FORMAT_CURRENCY_USD,
    ],
    [
        '$-1,111.11 ',
        '-1111.114',
        NumberFormat::FORMAT_CURRENCY_USD,
    ],
    [
        '$-1,111.12 ',
        '-1111.115',
        NumberFormat::FORMAT_CURRENCY_USD,
    ],
    [
        '$-1,111.12 ',
        '-1111.119',
        NumberFormat::FORMAT_CURRENCY_USD,
    ],
    [
        '$0 ',
        '0',
        NumberFormat::FORMAT_CURRENCY_USD_INTEGER,
    ],
    [
        '$1,000 ',
        '1000',
        NumberFormat::FORMAT_CURRENCY_USD_INTEGER,
    ],
    [
        '$1,111 ',
        '1111.1',
        NumberFormat::FORMAT_CURRENCY_USD_INTEGER,
    ],
    [
        '$1,111 ',
        '1111.4',
        NumberFormat::FORMAT_CURRENCY_USD_INTEGER,
    ],
    [
        '$1,112 ',
        '1111.5',
        NumberFormat::FORMAT_CURRENCY_USD_INTEGER,
    ],
    [
        '$1,112 ',
        '1111.9',
        NumberFormat::FORMAT_CURRENCY_USD_INTEGER,
    ],
    [
        '$0 ',
        '-0',
        NumberFormat::FORMAT_CURRENCY_USD_INTEGER,
    ],
    [
        '$-1,111 ',
        '-1111',
        NumberFormat::FORMAT_CURRENCY_USD_INTEGER,
    ],
    [
        '$-1,111 ',
        '-1111.1',
        NumberFormat::FORMAT_CURRENCY_USD_INTEGER,
    ],
    [
        '$-1,111 ',
        '-1111.4',
        NumberFormat::FORMAT_CURRENCY_USD_INTEGER,
    ],
    [
        '$-1,112 ',
        '-1111.5',
        NumberFormat::FORMAT_CURRENCY_USD_INTEGER,
    ],
    [
        '$-1,112 ',
        '-1111.9',
        NumberFormat::FORMAT_CURRENCY_USD_INTEGER,
    ],
    [
        '$0.00 ',
        '0',
        NumberFormat::FORMAT_CURRENCY_USD,
    ],
    [
        '$1,000.00 ',
        '1000',
        NumberFormat::FORMAT_CURRENCY_USD,
    ],
    [
        '$1,111.11 ',
        '1111.111',
        NumberFormat::FORMAT_CURRENCY_USD,
    ],
    [
        '$1,111.11 ',
        '1111.114',
        NumberFormat::FORMAT_CURRENCY_USD,
    ],
    [
        '$1,111.12 ',
        '1111.115',
        NumberFormat::FORMAT_CURRENCY_USD,
    ],
    [
        '$1,111.12 ',
        '1111.119',
        NumberFormat::FORMAT_CURRENCY_USD,
    ],
    [
        '$0.00 ',
        '-0',
        NumberFormat::FORMAT_CURRENCY_USD,
    ],
    [
        '$-1,111.00 ',
        '-1111',
        NumberFormat::FORMAT_CURRENCY_USD,
    ],
    [
        '$-1,111.11 ',
        '-1111.111',
        NumberFormat::FORMAT_CURRENCY_USD,
    ],
    [
        '$-1,111.11 ',
        '-1111.114',
        NumberFormat::FORMAT_CURRENCY_USD,
    ],
    [
        '$-1,111.12 ',
        '-1111.115',
        NumberFormat::FORMAT_CURRENCY_USD,
    ],
    [
        '$-1,111.12 ',
        '-1111.119',
        NumberFormat::FORMAT_CURRENCY_USD,
    ],
    [
        '$0 ',
        '0',
        NumberFormat::FORMAT_CURRENCY_USD_INTEGER,
    ],
    [
        '$1,000 ',
        '1000',
        NumberFormat::FORMAT_CURRENCY_USD_INTEGER,
    ],
    [
        '$1,111 ',
        '1111.1',
        NumberFormat::FORMAT_CURRENCY_USD_INTEGER,
    ],
    [
        '$1,111 ',
        '1111.4',
        NumberFormat::FORMAT_CURRENCY_USD_INTEGER,
    ],
    [
        '$1,112 ',
        '1111.5',
        NumberFormat::FORMAT_CURRENCY_USD_INTEGER,
    ],
    [
        '$1,112 ',
        '1111.9',
        NumberFormat::FORMAT_CURRENCY_USD_INTEGER,
    ],
    [
        '$0 ',
        '-0',
        NumberFormat::FORMAT_CURRENCY_USD_INTEGER,
    ],
    [
        '$-1,111 ',
        '-1111',
        NumberFormat::FORMAT_CURRENCY_USD_INTEGER,
    ],
    [
        '$-1,111 ',
        '-1111.1',
        NumberFormat::FORMAT_CURRENCY_USD_INTEGER,
    ],
    [
        '$-1,111 ',
        '-1111.4',
        NumberFormat::FORMAT_CURRENCY_USD_INTEGER,
    ],
    [
        '$-1,112 ',
        '-1111.5',
        NumberFormat::FORMAT_CURRENCY_USD_INTEGER,
    ],
    [
        '$-1,112 ',
        '-1111.9',
        NumberFormat::FORMAT_CURRENCY_USD_INTEGER,
    ],
    [
        '0.00 €',
        '0',
        NumberFormat::FORMAT_CURRENCY_EUR,
    ],
    [
        '1,000.00 €',
        '1000',
        NumberFormat::FORMAT_CURRENCY_EUR,
    ],
    [
        '1,111.11 €',
        '1111.111',
        NumberFormat::FORMAT_CURRENCY_EUR,
    ],
    [
        '1,111.11 €',
        '1111.114',
        NumberFormat::FORMAT_CURRENCY_EUR,
    ],
    [
        '1,111.12 €',
        '1111.115',
        NumberFormat::FORMAT_CURRENCY_EUR,
    ],
    [
        '1,111.12 €',
        '1111.119',
        NumberFormat::FORMAT_CURRENCY_EUR,
    ],
    [
        '0.00 €',
        '-0',
        NumberFormat::FORMAT_CURRENCY_EUR,
    ],
    [
        '-1,111.00 €',
        '-1111',
        NumberFormat::FORMAT_CURRENCY_EUR,
    ],
    [
        '-1,111.11 €',
        '-1111.111',
        NumberFormat::FORMAT_CURRENCY_EUR,
    ],
    [
        '-1,111.11 €',
        '-1111.114',
        NumberFormat::FORMAT_CURRENCY_EUR,
    ],
    [
        '-1,111.12 €',
        '-1111.115',
        NumberFormat::FORMAT_CURRENCY_EUR,
    ],
    [
        '-1,111.12 €',
        '-1111.119',
        NumberFormat::FORMAT_CURRENCY_EUR,
    ],
    [
        '0 €',
        '0',
        NumberFormat::FORMAT_CURRENCY_EUR_INTEGER,
    ],
    [
        '1,000 €',
        '1000',
        NumberFormat::FORMAT_CURRENCY_EUR_INTEGER,
    ],
    [
        '1,111 €',
        '1111.1',
        NumberFormat::FORMAT_CURRENCY_EUR_INTEGER,
    ],
    [
        '1,111 €',
        '1111.4',
        NumberFormat::FORMAT_CURRENCY_EUR_INTEGER,
    ],
    [
        '1,112 €',
        '1111.5',
        NumberFormat::FORMAT_CURRENCY_EUR_INTEGER,
    ],
    [
        '1,112 €',
        '1111.9',
        NumberFormat::FORMAT_CURRENCY_EUR_INTEGER,
    ],
    [
        '0 €',
        '-0',
        NumberFormat::FORMAT_CURRENCY_EUR_INTEGER,
    ],
    [
        '-1,111 €',
        '-1111',
        NumberFormat::FORMAT_CURRENCY_EUR_INTEGER,
    ],
    [
        '-1,111 €',
        '-1111.1',
        NumberFormat::FORMAT_CURRENCY_EUR_INTEGER,
    ],
    [
        '-1,111 €',
        '-1111.4',
        NumberFormat::FORMAT_CURRENCY_EUR_INTEGER,
    ],
    [
        '-1,112 €',
        '-1111.5',
        NumberFormat::FORMAT_CURRENCY_EUR_INTEGER,
    ],
    [
        '-1,112 €',
        '-1111.9',
        NumberFormat::FORMAT_CURRENCY_EUR_INTEGER,
    ],
    [
        ' $ -   ',
        '0',
        NumberFormat::FORMAT_ACCOUNTING_USD,
    ],
    [
        ' $ 1,000.00 ',
        '1000',
        NumberFormat::FORMAT_ACCOUNTING_USD,
    ],
    [
        ' $ 1,111.11 ',
        '1111.111',
        NumberFormat::FORMAT_ACCOUNTING_USD,
    ],
    [
        ' $ 1,111.11 ',
        '1111.114',
        NumberFormat::FORMAT_ACCOUNTING_USD,
    ],
    [
        ' $ 1,111.12 ',
        '1111.115',
        NumberFormat::FORMAT_ACCOUNTING_USD,
    ],
    [
        ' $ 1,111.12 ',
        '1111.119',
        NumberFormat::FORMAT_ACCOUNTING_USD,
    ],
    [
        ' $ -   ',
        '-0',
        NumberFormat::FORMAT_ACCOUNTING_USD,
    ],
    [
        ' $ (1,111.00)',
        '-1111',
        NumberFormat::FORMAT_ACCOUNTING_USD,
    ],
    [
        ' $ (1,111.11)',
        '-1111.111',
        NumberFormat::FORMAT_ACCOUNTING_USD,
    ],
    [
        ' $ (1,111.11)',
        '-1111.114',
        NumberFormat::FORMAT_ACCOUNTING_USD,
    ],
    [
        ' $ (1,111.12)',
        '-1111.115',
        NumberFormat::FORMAT_ACCOUNTING_USD,
    ],
    [
        ' $ (1,111.12)',
        '-1111.119',
        NumberFormat::FORMAT_ACCOUNTING_USD,
    ],
    [
        ' € -   ',
        '0',
        NumberFormat::FORMAT_ACCOUNTING_EUR,
    ],
    [
        ' € 1,000.00 ',
        '1000',
        NumberFormat::FORMAT_ACCOUNTING_EUR,
    ],
    [
        ' € 1,111.11 ',
        '1111.111',
        NumberFormat::FORMAT_ACCOUNTING_EUR,
    ],
    [
        ' € 1,111.11 ',
        '1111.114',
        NumberFormat::FORMAT_ACCOUNTING_EUR,
    ],
    [
        ' € 1,111.12 ',
        '1111.115',
        NumberFormat::FORMAT_ACCOUNTING_EUR,
    ],
    [
        ' € 1,111.12 ',
        '1111.119',
        NumberFormat::FORMAT_ACCOUNTING_EUR,
    ],
    [
        ' € -   ',
        '-0',
        NumberFormat::FORMAT_ACCOUNTING_EUR,
    ],
    [
        ' € (1,111.00)',
        '-1111',
        NumberFormat::FORMAT_ACCOUNTING_EUR,
    ],
    [
        ' € (1,111.11)',
        '-1111.111',
        NumberFormat::FORMAT_ACCOUNTING_EUR,
    ],
    [
        ' € (1,111.11)',
        '-1111.114',
        NumberFormat::FORMAT_ACCOUNTING_EUR,
    ],
    [
        ' € (1,111.12)',
        '-1111.115',
        NumberFormat::FORMAT_ACCOUNTING_EUR,
    ],
    [
        ' € (1,111.12)',
        '-1111.119',
        NumberFormat::FORMAT_ACCOUNTING_EUR,
    ],
    'issue 1929' => ['(79.3%)', -0.793, '#,##0.0%;(#,##0.0%)'],
    'percent without leading 0' => ['6.2%', 0.062, '##.0%'],
    'percent with leading 0' => ['06.2%', 0.062, '00.0%'],
    'percent lead0 no decimal' => ['06%', 0.062, '00%'],
    'percent nolead0 no decimal' => ['6%', 0.062, '##%'],
    '# does not add leading zeros' => ['5.00', 5, '#0.00'],
    'several # do not add leading zeros' => ['12', 12, '####0'],
    '# does not add leading zeros to negative number' => ['-5.00', -5, '##0.00'],
    '# does not add leading zeros to fraction' => ['$0.50', 0.5, '$##0.00'],
    '# without 0 in format' => ['5', 5, '###'],
    '# before several 0' => ['05', 5, '##00'],
    '# with space as separator' => [' 5.00', 5, '# ##0.00'],
    '# with space as separator and more digits' => ['1 234.50', 1234.5, '# ##0.00'],
    '# with hyphen as separator' => ['-12', 12, '###-###'],
    'leading zeros of negative number' => ['-0005', -5, '0000'],
    'leading zeros of negative number with decimals' => ['-005.0', -5, '000.0'],
    '# shows nothing for 0' => ['', 0, '#'],
    'several # show nothing for 0' => ['', 0, '###'],
    '# shows nothing for number rounded to 0' => ['', 0.4, '#'],
    '# shows number rounded to 1' => ['1', 0.6, '#'],
    '# shows nothing for 0 with thousands separator' => ['', 0, '#,###'],
    '# shows nothing for number rounded to 0 with thousands separator' => ['', 0.4, '#,###'],
    '# shows no 0 before decimals with thousands separator' => ['.50', 0.5, '#,###.00'],
    '# shows nothing for scaled number rounded to 0' => ['', 100, '#,'],
    '# shows nothing for 0 with prefix' => ['$', 0, '$#'],
    '# shows nothing for 0 with prefix and thousands separator' => ['$', 0, '$#,###'],
    '# shows nothing for 0 with suffix' => [' kg', 0, '#" kg"'],
    '# shows nothing for 0 with separator' => ['-', 0, '###-###'],
    '# shows nothing for 0 with space as separator' => ['$ ', 0, '$# ###'],
    '# shows nothing for 0 in first section' => ['', 0, '#;-#'],
    '# shows no 0 before decimals' => ['.00', 0, '#.00'],
    '# shows 0 if there is a 0 before decimals' => ['0.00', 0, '#0.00'],
    '# shows 0 if there is a 0 with thousands separator' => ['0', 0, '#,##0'],
    '# shows nothing for 0 in percent' => ['%', 0, '#%'],
    '# shows nothing for number rounded to 0 in percent' => ['%', 0.004, '##%'],
    '# shows no 0 before decimals in percent' => ['.5%', 0.005, '#.0%'],
    '# shows nothing for 0 in percent with thousands separator' => ['%', 0, '#,###%'],
    '# shows nothing for 0 in percent with space as separator' => [' %', 0, '# #%'],
    '# shows 0 if there is a 0 in percent' => ['0%', 0, '#0%'],
    'scientific small complex mask discard all decimals' => ['0 000.0', 1e-17, '0 000.0'],
    'scientific small complex mask keep some decimals' => ['-0 000.000027', -2.7e-5, '0 000.000000'],
    'scientific small complex mask keep some decimals trailing zero' => ['-0 000.000040', -4e-5, '0 000.000000'],
    'scientific large complex mask' => ['92' . str_repeat('0', 13) . ' 000.0', 9.2e17, '0 000.0'],
    'scientific very large complex mask PhpSpreadsheet does not match Excel' => ['1' . str_repeat('0', 18), 1e18, '0 000.0'],
    'scientific even larger complex mask PhpSpreadsheet does not match Excel' => ['43' . str_repeat('0', 89), 4.3e90, '0 000.0'],
    'scientific many decimal positions' => ['000 0.000 01', 1e-5, '000 0.000 00'],
    'round with scientific notation' => ['000 0.000 02', 1.6e-5, '000 0.000 00'],
    'round with no decimals' => ['009 8', 97.7, '000 0'],
    'round to 1 decimal' => ['009 7.2', 97.15, '000 0.0'],
    'truncate with no decimals' => ['009 7', 97.3, '000 0'],
    'truncate to 1 decimal' => ['009 7.1', 97.13, '000 0.0'],
    'scientific many decimal positions truncated' => ['000 0.000 00', 1e-7, '000 0.000 00'],
    'scientific very many decimal positions truncated' => ['000 0.000 00', 1e-17, '000 0.000 00'],
    [
        '€ 1,111.12 ',
        '1111.119',
        '[$€-nl_NL]_(#,##0.00_);[$€-nl_NL] (#,##0.00)',
    ],
    [
        '€ (1,111.12)',
        '-1111.119',
        '[$€-nl_NL]_(#,##0.00_);[$€-nl_NL] (#,##0.00)',
    ],
    [
        '€ 1,111.12 ',
        '1111.119',
        '[$€-en_US]_(#,##0.00_);[$€-en_US] (#,##0.00)',
    ],
    [
        '-1.2E+4',
        -12345.6789,
        '0.0E+00',
    ],
    [
        '-1.23E+4',
        -12345.6789,
        '0.00E+00',
    ],
    [
        '-1.235E+4',
        -12345.6789,
        '0.000E+00',
    ],
    [
        'Product SKU #12345',
        12345,
        '"Product SKU #"0',
    ],
    [
        'Product SKU #12-345',
        12345,
        '"Product SKU #"00-000',
    ],
    [
        '€12,345.74 Surplus for Product #12-345',
        12345.74,
        '[$€]#,##0.00" Surplus for Product #12-345";$-#,##0.00" Shortage for Product #12-345"',
    ],
    // Scaling
    [
        '12,000',
        12000,
        '#,###',
    ],
    [
        '12',
        12000,
        '#,',
    ],
    [
        '',
        120,
        '#,',
    ],
    [
        '.12',
        120,
        '#,.00',
    ],
    [
        '12k',
        12000,
        '#,k',
    ],
    [
        '12.2',
        12200000,
        '0.0,,',
    ],
    [
        '12.2 M',
        12200000,
        '0.0,, M',
    ],
    [
        '1,025.13',
        1025132.36,
        '#,###,.##',
    ],
    [
        '.05',
        50,
        '#.00,',
    ],
    [
        '50.05',
        50050,
        '#.00,',
    ],
    [
        '555.50',
        555500,
        '#.00,',
    ],
    [
        '.56',
        555500,
        '#.00,,',
    ],
    // decimal placement
    [
        ' 44.398',
        44.398,
        '???.???',
    ],
    [
        '102.65 ',
        102.65,
        '???.???',
    ],
    [
        '  2.8  ',
        2.8,
        '???.???',
    ],
    [
        '  3',
        2.8,
        '???',
    ],
    [
        '12,345',
        12345,
        '?,???',
    ],
    [
        '123',
        123,
        '?,???',
    ],
    [
        '$.50',
        0.5,
        '$?.00',
    ],
    [
        'Part Cost $.50',
        0.5,
        'Part Cost $?.00',
    ],
    // Empty Section
    [
        '',
        -12345.6789,
        '#,##0.00;',
    ],
    [
        '',
        -12345.6789,
        '#,##0.00;;"---"',
    ],
    'issue 4124' => ['1 HUF', 1, '#,##0_-[$HUF]'],
    'issue 4242 General with dollar sign' => [
        'General $200 - 200', // expected result
        'General $200 - 200', // cell contents
        NumberFormat::FORMAT_GENERAL, // cell style
    ],
    'issue 4242 Text with dollar sign' => [
        'Text $200 - 200',
        'Text $200 - 200',
        NumberFormat::FORMAT_TEXT,
    ],
    'issue 4242 Text with quotes, format without' => [
        '"Hello" she said and "Hello" I replied',
        '"Hello" she said and "Hello" I replied',
        NumberFormat::FORMAT_TEXT,
    ],
    'issue 4242 Format with quotes, text without' => [
        'Text: $200 - 200',
        '$200 - 200',
        '"Text: "' . NumberFormat::FORMAT_TEXT,
    ],
    'issue 4242 single quote mark' => [
        '"',
        '"',
        '@',
    ],
    'issue 4242 dollar sign' => [
        '$100',
        '$100',
        '@',
    ],
    'issue 4242 repeat unquoted at signs' => [
        'xy xy xy',
        'xy',
        '@ @ @',
    ],
    'issue 4242 quotes in format and text' => [
        'Text: "Hooray" for me',
        '"Hooray" for me',
        '"Text: "' . NumberFormat::FORMAT_TEXT,
    ],
    'issue 4242 escaped quote in format' => [
        '"Hello"',
        'Hello',
        '\"@\"',
    ],
    'issue 5069 escaped character in format' => [
        'TestX',
        'Test',
        '@\X',
    ],
    'issue 5069 quoted character in format' => [
        'TestX',
        'Test',
        '@"X"',
    ],
    'issue 5069 escaped space after quoted text' => [
        'Prefix Test',
        'Test',
        '"Prefix"\ @',
    ],
    'issue 5069 escaped multibyte character' => [
        'Test様',
        'Test',
        '@\様',
    ],
    'issue 5069 escaped at sign' => [
        'Test@',
        'Test',
        '@\@',
    ],
    'issue 5069 escaped backslash' => [
        'Test\\',
        'Test',
        '@\\\\',
    ],
    'issue 5069 backslash in quoted text' => [
        'a\bTest',
        'Test',
        '"a\b"@',
    ],
    'issue 5069 backslashes in text, escaped character in format' => [
        '\\\server\share\1!',
        '\\\server\share\1',
        '@\!',
    ],
    'issue 5069 backslashes in text, quoted text in format' => [
        'Path: \\\server\share\1',
        '\\\server\share\1',
        '"Path: "@',
    ],
    'zeros in literal after number' => [
        '12.50 / 1000 pcs',
        12.5,
        '#,##0.00" / 1000 pcs"',
    ],
    'zero in literal before number' => [
        'Top 10: 10',
        10,
        '"Top 10: "0',
    ],
    'percentage in literal is not a percentage format' => [
        '5.00 (incl. 20% VAT)',
        5,
        '0.00" (incl. 20% VAT)"',
    ],
    'percent sign after space in literal' => [
        '5.00 at 5 %',
        5,
        '0.00" at 5 %"',
    ],
    'percentage format with percentage in literal' => [
        '50% of 100%',
        0.5,
        '0%" of 100%"',
    ],
    'percentage format with comma in literal' => [
        '50%, rounded',
        0.5,
        '0%", rounded"',
    ],
    'zero and comma in literal do not scale number' => [
        '5 of 100, total',
        5,
        '0" of 100, total"',
    ],
    'zeros in literals of negative section' => [
        '-5 of 10',
        -5,
        '0" of 10";-0" of 10"',
    ],
    'asterisk and underscore in literal' => [
        '5* a_b',
        5,
        '0"* a_b"',
    ],
    'escaped zero' => [
        '50',
        5,
        '0\0',
    ],
    'escaped quotes' => [
        '"5.00"',
        5,
        '\"0.00\"',
    ],
    'escaped backslash before literal' => [
        '5\ 10',
        5,
        '0\\\" 10"',
    ],
    'escaped dots between digits' => [
        '12.34.56',
        123456,
        '00\.00\.00',
    ],
    'more than one decimal point' => [
        '12345.6789.1234',
        123456789.1234,
        '0000.0000.0000',
    ],
    'zeros in literal of date format' => [
        '2020 (100%) 06',
        44000,
        'yyyy" (100%) "mm',
    ],
    'General with quoted text' => [
        '12 kg',
        12,
        'General" kg"',
    ],
    'General with quoted text, negative' => [
        '-12.5 kg',
        -12.5,
        'General" kg"',
    ],
    'General with space before quoted text' => [
        '12 kg',
        12,
        'General "kg"',
    ],
    'General with space before quoted text, negative' => [
        '-12.5 kg',
        -12.5,
        'General "kg"',
    ],
    'General with escaped text' => [
        '12 kg',
        12,
        'General\ \k\g',
    ],
    'General with escaped text, negative' => [
        '-12.5 kg',
        -12.5,
        'General\ \k\g',
    ],
    'General with quoted prefix' => [
        'approx 12',
        12,
        '"approx "General',
    ],
    'General with quoted prefix, negative' => [
        'approx -12.5',
        -12.5,
        '"approx "General',
    ],
    'General with text in negative section' => [
        'minus 12.5 kg',
        -12.5,
        'General" kg";"minus "General" kg"',
    ],
    'General with digits, dot and percent sign in quoted text' => [
        '12 no. 10 %',
        12,
        'General" no. 10 %"',
    ],
    'General with currency symbol' => [
        '12 €',
        12,
        'General [$€-407]',
    ],
    'General only in quoted text' => [
        'General 12',
        12,
        '"General "0',
    ],
    'starts with decimal point' => ['.50', 0.5, '.00'],
    'starts with decimal point, whole part' => ['1234.50', 1234.5, '.00'],
    'starts with decimal point, rounded to a whole number' => ['1.00', 0.999, '.00'],
    'starts with decimal point, negative' => ['-.50', -0.5, '.00'],
    'starts with decimal point, zero' => ['.00', 0, '.00'],
    'starts with decimal point, currency' => ['$.50', 0.5, '$.00'],
    'starts with decimal point, quoted text' => ['No. 1.0 .50', 0.5, '"No. 1.0 ".00'],
    'starts with decimal point, color' => ['.50', 0.5, '[Red].00'],
    'starts with decimal point, two sections' => ['(.25)', -0.25, '.00;(.00)'],
    'starts with decimal point, scaled' => ['1.2M', 1234567, '.0,,"M"'],
    'starts with decimal point, percentage' => ['50.00%', 0.5, '.00%'],
    'decimal point in quoted text only' => ['No.5', 5, '"No."0'],
];
