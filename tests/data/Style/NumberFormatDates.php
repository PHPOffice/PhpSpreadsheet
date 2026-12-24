<?php

declare(strict_types=1);

return [
    [
        '19-12-1960 01:30:00',
        22269.0625,
        'dd-mm-yyyy hh:mm:ss',
    ],
    'Oasis uses upper-case' => [
        '12/19/1960 01:30:00',
        22269.0625,
        'MM/DD/YYYY HH:MM:SS',
    ],
    'plaintext escaped with backslash' => [
        '1960-12-19T01:30:00',
        22269.0625,
        'yyyy-mm-dd\Thh:mm:ss',
    ],
    'plaintext in quotes' => [
        '1960-12-19T01:30:00 Z',
        22269.0625,
        'yyyy-mm-dd"T"hh:mm:ss \Z',
    ],
    'quoted formatting characters' => [
        'y-m-d 1960-12-19 h:m:s 01:30:00',
        22269.0625,
        '"y-m-d" yyyy-mm-dd "h:m:s" hh:mm:ss',
    ],
    'quoted formatting non-ascii characters' => [
        '§1960-12-19',
        22269.0625,
        '"§"yyyy-mm-dd',
    ],
    'fractional/decimal time' => [
        '2023/02/28 0:00:00.000',
        44985,
        'yyyy/mm/dd\ h:mm:ss.000',
    ],
    [
        '2023/02/28 07:35:02.400',
        44985.316,
        'yyyy/mm/dd\ hh:mm:ss.000',
    ],
    [
        '2023/02/28 07:35:13.067',
        44985.316123456,
        'yyyy/mm/dd\ hh:mm:ss.000',
    ],
    [
        '2023/02/28 07:35:13.07',
        44985.316123456,
        'yyyy/mm/dd\ hh:mm:ss.00',
    ],
    [
        '2023/02/28 07:35:13.1',
        44985.316123456,
        'yyyy/mm/dd\ hh:mm:ss.0',
    ],
    [
        '07:35:00 AM',
        43270.315972222,
        'hh:mm:ss\ AM/PM',
    ],
    [
        '02:29:00 PM',
        43270.603472222,
        'hh:mm:ss\ AM/PM',
    ],
    '12-hour clock with quoted literal before AM/PM' => [
        '2:29 PM',
        43270.603472222,
        'h:mm" "AM/PM',
    ],
    '12-hour clock with quoted literal in front' => [
        'at 2:29 PM',
        43270.603472222,
        '"at "h:mm AM/PM',
    ],
    '12-hour clock with AM/PM in front' => [
        'PM 2:29',
        43270.603472222,
        'AM/PM h:mm',
    ],
    '24-hour clock with AM/PM only in quoted literal' => [
        '14:29 (not AM/PM)',
        43270.603472222,
        'h:mm "(not AM/PM)"',
    ],
    'A/P in the morning' => [
        '7:35 A',
        43270.315972222,
        'h:mm A/P',
    ],
    'A/P in the afternoon' => [
        '02:29:00 P',
        43270.603472222,
        'hh:mm:ss\ A/P',
    ],
    'A/P when time is rounded up to noon' => [
        '12:00 P',
        43270.499999,
        'h:mm A/P',
    ],
    '12-hour clock with minutes after hours without colon' => [
        '0229 PM',
        43270.603472222,
        'hhmm" "AM/PM',
    ],
    'A/P with minutes between quoted literals' => [
        '2h 29m P',
        43270.603472222,
        'h"h" mm"m" A/P',
    ],
    [
        '8/20/2018',
        43332,
        '[$-409]m/d/yyyy',
    ],
    [
        '8/20/2018',
        43332,
        '[$-1010409]m/d/yyyy',
    ],
    [
        '27:15',
        1.1354166666667,
        '[h]:mm',
    ],
    [
        '19331018',
        12345.6789,
        '[DBNum4][$-804]yyyymmdd;@',
    ],
    // Technically should be １９３３１０１８
    [
        '19331018',
        12345.6789,
        '[DBNum3][$-zh-CN]yyyymmdd;@',
    ],
    'hour with leading 0 and minute' => [
        '03:36',
        1.15,
        'hh:mm',
    ],
    'hour without leading 0 and minute' => [
        '3:36',
        1.15,
        'h:mm',
    ],
    'hour truncated not rounded' => [
        '27',
        1.15,
        '[hh]',
    ],
    'interval hour > 10 so no need for leading 0 and minute' => [
        '27:36',
        1.15,
        '[hh]:mm',
    ],
    'interval hour > 10 no leading 0 and minute' => [
        '27:36',
        1.15,
        '[h]:mm',
    ],
    'interval hour with leading 0 and minute' => [
        '03:36',
        0.15,
        '[hh]:mm',
    ],
    'interval hour no leading 0 and minute' => [
        '3:36',
        0.15,
        '[h]:mm',
    ],
    'interval hours > 100 and minutes no need for leading 0' => [
        '123:36',
        5.15,
        '[hh]:mm',
    ],
    'interval hours > 100 and minutes no leading 0' => [
        '123:36',
        5.15,
        '[h]:mm',
    ],
    'interval minutes > 10 no need for leading 0' => [
        '1656',
        1.15,
        '[mm]',
    ],
    'interval minutes > 10 no leading 0' => [
        '1656',
        1.15,
        '[m]',
    ],
    'interval minutes < 10 leading 0' => [
        '07',
        0.005,
        '[mm]',
    ],
    'interval minutes < 10 no leading 0' => [
        '7',
        0.005,
        '[m]',
    ],
    'interval minutes and seconds' => [
        '07:12',
        0.005,
        '[mm]:ss',
    ],
    'interval seconds' => [
        '432',
        0.005,
        '[ss]',
    ],
    'interval seconds rounded up leading 0' => [
        '09',
        0.0001,
        '[ss]',
    ],
    'interval seconds rounded up no leading 0' => [
        '9',
        0.0001,
        '[s]',
    ],
    'interval seconds rounded down' => [
        '6',
        0.00007,
        '[s]',
    ],
    'minutes right after hours' => [
        '1305',
        45292.545243056,
        'hhmm',
    ],
    'minutes in timestamp without separators' => [
        '20240101130509',
        45292.545243056,
        'yyyymmddhhmmss',
    ],
    'minutes with separators other than colon' => [
        '2024-01-01 13-05-09',
        45292.545243056,
        'yyyy-mm-dd hh-mm-ss',
    ],
    'minutes after hours and quoted literal' => [
        '13h 05m',
        45292.545243056,
        'h"h" mm"m"',
    ],
    'minutes after interval hours and quoted literal' => [
        '27h 36m',
        1.15,
        '[h]"h" mm"m"',
    ],
    'minutes in East Asian built-in format 32' => [
        '13時05分',
        45292.545243056,
        'h"時"mm"分"',
    ],
    'minutes before seconds' => [
        '05m 09s',
        45292.545243056,
        'mm"m" ss"s"',
    ],
    'minutes without leading 0' => [
        '13:5',
        45292.545243056,
        'h:m',
    ],
    'minutes without leading 0 are rounded along with seconds' => [
        '13:6',
        45292.545833,
        'h:m',
    ],
    'month with colons is not minutes' => [
        '31:01:2024',
        45322.545243056,
        'dd:mm:yyyy',
    ],
    'month before hours' => [
        '31/01 13:05',
        45322.545243056,
        'dd/mm hh:mm',
    ],
    'month after time with AM/PM' => [
        '1 PM, 01/31',
        45322.545243056,
        'h AM/PM, mm/dd',
    ],
    'first letter of month' => [
        'M',
        45369,
        'mmmmm',
    ],
    'first letter of month is upper case in upper case format' => [
        'M',
        45369,
        'MMMMM',
    ],
    'first letter of month with locale' => [
        'J-24',
        45292,
        '[$-409]mmmmm-yy;@',
    ],
    'first letter of month which is a PHP format code' => [
        'D 2024',
        45627,
        'mmmmm yyyy',
    ],
    'first letter of month with quoted literal' => [
        'month: S',
        45536,
        '"month: "mmmmm',
    ],
    'first letter of month when time is rounded up to the next month' => [
        'F 00:00:00',
        45322.999999,
        'mmmmm hh:mm:ss',
    ],
];
